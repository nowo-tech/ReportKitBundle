<?php

declare(strict_types=1);

namespace Nowo\ReportKitBundle\Tests\Integration\Database;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\Persistence\ManagerRegistry;
use Nowo\ReportKitBundle\Application\Run\DueReportsDispatcher;
use Nowo\ReportKitBundle\Application\Run\RunResult;
use Nowo\ReportKitBundle\Application\Run\ScheduledReportRunner;
use Nowo\ReportKitBundle\Contract\ContextRef;
use Nowo\ReportKitBundle\Contract\Event\ReportSubscriptionChangedEvent;
use Nowo\ReportKitBundle\Contract\Event\ScheduledReportSentEvent;
use Nowo\ReportKitBundle\Contract\Exception\SubscriptionLimitException;
use Nowo\ReportKitBundle\Contract\Frequency;
use Nowo\ReportKitBundle\Contract\Message\DispatchDueReportsMessage;
use Nowo\ReportKitBundle\Contract\Message\RunScheduledReportMessage;
use Nowo\ReportKitBundle\Contract\PauseReason;
use Nowo\ReportKitBundle\Contract\ReportParameters;
use Nowo\ReportKitBundle\Contract\RunStatus;
use Nowo\ReportKitBundle\Contract\Schedule;
use Nowo\ReportKitBundle\Contract\SubscriptionsInterface;
use Nowo\ReportKitBundle\Contract\SubscriptionView;
use Nowo\ReportKitBundle\Infrastructure\Persistence\AfterCommitQueue;
use Nowo\ReportKitBundle\Infrastructure\Persistence\AfterCommitQueueResetListener;
use Nowo\ReportKitBundle\Tests\Fixtures\FlushSpy;
use Nowo\ReportKitBundle\Tests\Fixtures\RecordingListener;
use Nowo\ReportKitBundle\Tests\Fixtures\Subscription\RecordingMailer;
use Nowo\ReportKitBundle\Tests\Integration\Kernel\Host;
use Nowo\ReportKitBundle\Tests\Integration\Kernel\KernelTestCase;
use Nowo\ReportKitBundle\Tests\Integration\Kernel\TestKernel;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Contracts\Service\ResetInterface;

/**
 * The S3 functional suite, run on both host kinds and on every database of the CI matrix: create (cap, exact owners),
 * claim and run as the owner through the container services, the mail to the owner's current address, a paused
 * owner, events after the commit of a host transaction, and no host flush.
 */
abstract class SubscriptionFunctionalTestCase extends KernelTestCase
{
    protected TestKernel $kernel;

    abstract protected function host(): Host;

    protected function setUp(): void
    {
        $host         = $this->host();
        $url          = Host::databaseUrl();
        $configure    = $host->configure($url);
        $this->kernel = $this->bootKernel($host->bundleConfig(), $url, static function (ContainerConfigurator $c) use ($configure): void {
            $configure($c);
            $c->services()->set(FlushSpy::class)->public()->tag('doctrine.event_listener', ['event' => 'onFlush']);
            $c->services()->set(RecordingListener::class)->public()
                ->tag('kernel.event_listener', ['event' => 'nowo_report_kit.subscription_changed', 'method' => 'onEvent'])
                ->tag('kernel.event_listener', ['event' => 'nowo_report_kit.scheduled_report_sent', 'method' => 'onEvent'])
                ->tag('kernel.event_listener', ['event' => 'nowo_report_kit.scheduled_report_paused', 'method' => 'onEvent']);
        });
        $host->resetSchema($this->kernel);
        foreach (['alice', 'bob'] as $id) {
            $host->createUser($this->kernel, $id);
        }
    }

    public function testCreateClaimRunAndSendAsTheOwner(): void
    {
        $flushes = $this->service(FlushSpy::class)->flushes;
        $view    = $this->subscribe('alice');
        $this->clock()->modify('+1 day');
        $runs = $this->dispatcher()->claim(new DispatchDueReportsMessage())->runs;
        self::assertCount(1, $runs);

        $result = $this->runner()->run($runs[0]);
        self::assertSame(RunStatus::Sent, $result->status);
        self::assertSame(RunResult::DUPLICATE, $this->runner()->run($runs[0])->code);
        $mails = $this->mailer()->sent;
        self::assertCount(1, $mails);
        self::assertSame('alice@example.test', $mails[0]->to);
        self::assertTrue($mails[0]->owner->equals($this->host()->owner('alice')));
        self::assertSame($this->host()->kind === Host::DDD ? 'es' : 'en', $mails[0]->locale);
        self::assertSame($flushes, $this->service(FlushSpy::class)->flushes, 'no entity manager was flushed by the bundle');

        $classes = [];
        foreach ($this->service(RecordingListener::class)->events as $event) {
            $classes[] = $event::class;
        }
        self::assertSame([ReportSubscriptionChangedEvent::class, ScheduledReportSentEvent::class], $classes);
        self::assertSame('sent', $this->connection()->fetchOne('SELECT last_status FROM ' . $this->host()->tablePrefix() . 'report_subscription WHERE id = ?', [$view->id->value]));
    }

    public function testTheCapAndTheOwnersAreExactOnThisDatabase(): void
    {
        foreach ([1, 2, 3] as $i) {
            $this->subscribe('usera');
        }
        try {
            $this->subscribe('usera');
            self::fail('cap passed');
        } catch (SubscriptionLimitException) {
        }
        $other         = $this->subscribe('UserA');
        $subscriptions = $this->service(SubscriptionsInterface::class);
        self::assertCount(3, $subscriptions->ofOwner($this->host()->owner('usera')));
        self::assertCount(1, $subscriptions->ofOwner($this->host()->owner('UserA')));
        self::assertNull($subscriptions->get($this->host()->owner('usera'), $other->id), 'a look-alike owner never reaches the row');
        self::assertFalse($subscriptions->delete($this->host()->owner('usera'), $other->id));
        // SQL level: the binary collation keeps the two owners apart (MySQL / MariaDB NO PAD, exact elsewhere).
        self::assertSame(3, (int) $this->connection()->fetchOne('SELECT COUNT(*) FROM ' . $this->host()->tablePrefix() . 'report_subscription WHERE owner_id = ?', ['usera']));
        self::assertSame(0, (int) $this->connection()->fetchOne('SELECT COUNT(*) FROM ' . $this->host()->tablePrefix() . 'report_subscription WHERE owner_id = ?', ['usera ']));
    }

    public function testForgetOwnerErasesOnlyThatOwnerOnThisDatabase(): void
    {
        $this->subscribe('usera');
        $this->runner()->run($this->claimOne());
        $this->subscribe('UserA');
        $this->subscribe('alice');
        $subscriptions = $this->service(SubscriptionsInterface::class);

        self::assertSame(['subscriptions' => 1, 'runs' => 1], $subscriptions->forgetOwner($this->host()->owner('usera')));
        self::assertSame([], $subscriptions->ofOwner($this->host()->owner('usera')));
        self::assertCount(1, $subscriptions->ofOwner($this->host()->owner('UserA')), 'the look-alike owner keeps its row');
        self::assertCount(1, $subscriptions->ofOwner($this->host()->owner('alice')));
        $locks = $this->connection()->fetchFirstColumn('SELECT owner_id FROM ' . $this->host()->tablePrefix() . 'report_owner_lock ORDER BY owner_id');
        sort($locks);
        self::assertSame(['UserA', 'alice'], $locks);
    }

    public function testAnOwnerWhoIsNoLongerActiveIsPausedNotMailed(): void
    {
        $view = $this->subscribe('bob', new ContextRef('project', 'b1'));
        $this->host()->deactivate($this->kernel, 'bob');
        $this->clock()->modify('+1 day');
        $run    = $this->dispatcher()->claim(new DispatchDueReportsMessage())->runs[0];
        $result = $this->runner()->run($run);
        self::assertSame([RunStatus::Paused, PauseReason::OwnerInactive], [$result->status, $result->reason]);
        self::assertSame([], $this->mailer()->sent);
        $paused = $this->service(SubscriptionsInterface::class)->get($this->host()->owner('bob'), $view->id);
        self::assertNotNull($paused);
        self::assertSame(PauseReason::OwnerInactive, $paused->pauseReason);
    }

    public function testEventsWaitForTheCommitOfAHostTransaction(): void
    {
        $connection = $this->connection();
        $listener   = $this->service(RecordingListener::class);
        $connection->beginTransaction();
        $view = $this->subscribe('alice');
        self::assertSame([], $listener->events, 'held until the host commits');
        $connection->commit();
        self::assertSame([], $listener->events, 'never inside the driver commit (audit ZJM)');
        $this->boundary()->onBoundary();
        self::assertCount(1, $listener->events, 'at level 0: the request boundary at the latest');

        $connection->beginTransaction();
        $this->service(SubscriptionsInterface::class)->setEnabled($this->host()->owner('alice'), $view->id, false);
        $connection->rollBack();
        self::assertCount(1, $listener->events, 'a rollback drops the event');
        $again = $this->service(SubscriptionsInterface::class)->get($this->host()->owner('alice'), $view->id);
        self::assertNotNull($again);
        self::assertTrue($again->enabled, 'and the change');
    }

    /**
     * Audit ZJM-1/3: a host listener that writes in its own `transactional()` after a joined write. Before the fix it
     * ran inside the driver commit at nesting level 1 (duplicates on MySQL, a lost row and a connection stuck at level
     * 1 on PostgreSQL); now it runs at level 0, once per event, and the connection stays usable.
     */
    public function testAHostListenerWritingInItsOwnTransactionRunsAtLevelZero(): void
    {
        $connection = $this->connection();
        $connection->executeStatement('DROP TABLE IF EXISTS zjm_probe');
        $connection->executeStatement('CREATE TABLE zjm_probe (owner_id VARCHAR(40) NOT NULL, nesting INT NOT NULL)');
        $events = $this->service('event_dispatcher');
        self::assertInstanceOf(EventDispatcherInterface::class, $events);
        $events->addListener('nowo_report_kit.subscription_changed', static function (ReportSubscriptionChangedEvent $event) use ($connection): void {
            $level = $connection->getTransactionNestingLevel();
            $connection->transactional(static function (Connection $c) use ($event, $level): void {
                $c->insert('zjm_probe', ['owner_id' => $event->owner->id, 'nesting' => $level]);
            });
        });

        $connection->beginTransaction();
        $this->subscribe('alice');
        $connection->commit();
        self::assertSame(0, $connection->getTransactionNestingLevel());
        self::assertSame(0, (int) $connection->fetchOne('SELECT COUNT(*) FROM zjm_probe'), 'not inside the driver commit');

        // The next unit of work on the same connection: runs the ready work first, at level 0, then its own.
        $this->subscribe('bob');
        self::assertSame(0, $connection->getTransactionNestingLevel());
        self::assertFalse($connection->isTransactionActive());
        // Committed for real: visible on a new connection.
        $connection->close();
        self::assertSame([['alice', 0], ['bob', 0]], $this->probeRows($connection), 'each listener write committed exactly once, at level 0');

        // A following host unit on the same connection still works.
        $connection->beginTransaction();
        $this->subscribe('alice');
        $connection->commit();
        $this->boundary()->onBoundary();
        self::assertSame(0, $connection->getTransactionNestingLevel());
        self::assertCount(3, $this->probeRows($connection));
        $connection->executeStatement('DROP TABLE zjm_probe');
    }

    /**
     * Audit ZJM-4: a driver commit that fails (a PostgreSQL deferred unique constraint) drops the held event; it never
     * shows up with a later transaction of the same connection.
     */
    public function testAFailedCommitLeavesNoPhantomEvent(): void
    {
        $connection = $this->connection();
        if (!$connection->getDatabasePlatform() instanceof PostgreSQLPlatform) {
            self::markTestSkipped('Deferred constraints: PostgreSQL only.');
        }
        $connection->executeStatement('DROP TABLE IF EXISTS zjm_defer');
        $connection->executeStatement('CREATE TABLE zjm_defer (id INT NOT NULL, CONSTRAINT zjm_defer_u UNIQUE (id) DEFERRABLE INITIALLY DEFERRED)');
        $listener = $this->service(RecordingListener::class);

        $connection->beginTransaction();
        $connection->executeStatement('INSERT INTO zjm_defer (id) VALUES (1), (1)');
        $this->subscribe('alice');
        try {
            $connection->commit();
            self::fail('the deferred constraint fails the commit');
        } catch (UniqueConstraintViolationException) {
        }
        self::assertSame(0, $connection->getTransactionNestingLevel());

        $connection->beginTransaction();
        $this->subscribe('bob');
        $connection->commit();
        $this->boundary()->onBoundary();
        $owners = [];
        foreach ($listener->events as $event) {
            self::assertInstanceOf(ReportSubscriptionChangedEvent::class, $event);
            $owners[] = $event->owner->id;
        }
        self::assertSame(['bob'], $owners, 'no phantom event of the failed transaction');
        self::assertSame(0, (int) $connection->fetchOne('SELECT COUNT(*) FROM ' . $this->host()->tablePrefix() . 'report_subscription WHERE owner_id = ?', ['alice']));
        $connection->executeStatement('DROP TABLE zjm_defer');
    }

    /**
     * Audit ZJM-2 / N2, default: a connection still inside a transaction at the end of the request is only reported;
     * the host's transaction (a test wrapping the kernel, a commit in `kernel.terminate`) keeps working and its events
     * run at the boundary after its commit.
     */
    public function testTheBoundaryLeavesAnOpenTransactionAloneByDefault(): void
    {
        $connection = $this->connection();
        $listener   = $this->service(RecordingListener::class);
        $connection->beginTransaction();
        $this->subscribe('alice');
        $this->boundary()->onBoundary();
        self::assertSame(1, $connection->getTransactionNestingLevel(), 'not closed');
        self::assertSame([], $listener->events);
        self::assertFalse($this->boundary()->drain(), 'nothing runs inside the transaction');
        $connection->commit();
        $this->boundary()->onBoundary();
        self::assertCount(1, $listener->events, 'the host commit after the first boundary is announced');
        self::assertSame(1, (int) $connection->fetchOne('SELECT COUNT(*) FROM ' . $this->host()->tablePrefix() . 'report_subscription WHERE owner_id = ?', ['alice']));
    }

    /**
     * Audit ZJM-2 / N2, `doctrine.close_open_transaction_at_boundary: true` (worker mode): the connection is closed, so
     * the next request starts at level 0 and nothing of the open transaction is kept.
     */
    public function testTheBoundaryClosesAnOpenTransactionWhenConfigured(): void
    {
        $connection = $this->connection();
        $listener   = $this->service(RecordingListener::class);
        $registry   = $this->service('doctrine');
        self::assertInstanceOf(ManagerRegistry::class, $registry);
        $boundary = new AfterCommitQueueResetListener($this->service(AfterCommitQueue::class), $registry, $this->host()->kind === Host::DDD ? 'ddd' : 'default', null, true);
        $connection->beginTransaction();
        $this->subscribe('alice');
        $boundary->onBoundary();
        self::assertSame(0, $connection->getTransactionNestingLevel());
        self::assertSame([], $listener->events, 'never committed: dropped');
        self::assertSame(0, (int) $connection->fetchOne('SELECT COUNT(*) FROM ' . $this->host()->tablePrefix() . 'report_subscription WHERE owner_id = ?', ['alice']));
        $this->subscribe('bob');
        self::assertCount(1, $listener->events);
    }

    /**
     * Audit ZJM R1: `kernel.reset` (Messenger after every message, the test client between requests) inside a host
     * transaction neither runs nor drops anything: the event of the unit committed before it and the event of the open
     * transaction both arrive once the host commits.
     */
    public function testKernelResetInsideATransactionKeepsCommittedAndHeldEvents(): void
    {
        $connection = $this->connection();
        $listener   = $this->service(RecordingListener::class);
        $connection->beginTransaction();
        $this->subscribe('alice');
        $connection->commit();
        $connection->beginTransaction();
        $this->subscribe('bob');
        $this->boundary()->onBoundary();
        $resetter = $this->service('services_resetter');
        self::assertInstanceOf(ResetInterface::class, $resetter);
        $resetter->reset();
        self::assertSame(1, $connection->getTransactionNestingLevel());
        self::assertSame([], $listener->events, 'nothing runs inside the open transaction');
        $connection->commit();
        $this->boundary()->onBoundary();
        self::assertSame(['alice', 'bob'], $this->owners($listener), 'nothing committed is dropped');
    }

    /**
     * Audit ZJM R1: `kernel.reset` at level 0 delivers the ready events, then forgets what was never committed.
     */
    public function testKernelResetAtLevelZeroDeliversReadyEvents(): void
    {
        $connection = $this->connection();
        $listener   = $this->service(RecordingListener::class);
        $connection->beginTransaction();
        $this->subscribe('alice');
        $connection->commit();
        $this->boundary(); // built by the first boundary event of the process, before any kernel.reset
        $resetter = $this->service('services_resetter');
        self::assertInstanceOf(ResetInterface::class, $resetter);
        $resetter->reset();
        self::assertCount(1, $listener->events);
        $queue = $this->service(AfterCommitQueue::class);
        self::assertInstanceOf(AfterCommitQueue::class, $queue);
        self::assertSame(0, $queue->readyCount());
    }

    /**
     * Audit ZJM R2: a write inside a savepoint the host rolls back is never announced; a released savepoint keeps it.
     */
    public function testASavepointRollbackDropsItsEvent(): void
    {
        $connection = $this->connection();
        $listener   = $this->service(RecordingListener::class);
        $connection->beginTransaction();
        $connection->beginTransaction();
        $this->subscribe('alice');
        $connection->rollBack();
        $connection->beginTransaction();
        $this->subscribe('bob');
        $connection->commit();
        $connection->commit();
        $this->boundary()->onBoundary();
        self::assertSame(['bob'], $this->owners($listener));
        self::assertSame(0, (int) $connection->fetchOne('SELECT COUNT(*) FROM ' . $this->host()->tablePrefix() . 'report_subscription WHERE owner_id = ?', ['alice']));
    }

    /**
     * @return list<string> owner ids of the recorded subscription events, in order
     */
    private function owners(RecordingListener $listener): array
    {
        $owners = [];
        foreach ($listener->events as $event) {
            self::assertInstanceOf(ReportSubscriptionChangedEvent::class, $event);
            $owners[] = $event->owner->id;
        }

        return $owners;
    }

    protected function boundary(): AfterCommitQueueResetListener
    {
        return $this->service(AfterCommitQueueResetListener::class);
    }

    /**
     * @return list<array{string, int}>
     */
    private function probeRows(Connection $connection): array
    {
        $rows = [];
        foreach ($connection->fetchAllAssociative('SELECT owner_id, nesting FROM zjm_probe ORDER BY owner_id') as $row) {
            $rows[] = [(string) $row['owner_id'], (int) $row['nesting']];
        }

        return $rows;
    }

    protected function subscribe(string $owner, ?ContextRef $context = null): SubscriptionView
    {
        return $this->service(SubscriptionsInterface::class)->create($this->host()->owner($owner), 'orders', new ReportParameters(7, $context), new Schedule(Frequency::Daily, 1, 1, 7, 'Europe/Madrid'), []);
    }

    protected function connection(): Connection
    {
        return $this->host()->entityManager($this->kernel)->getConnection();
    }

    protected function clock(): MockClock
    {
        $clock = $this->service('clock');
        self::assertInstanceOf(MockClock::class, $clock);

        return $clock;
    }

    protected function dispatcher(): DueReportsDispatcher
    {
        return $this->service(DueReportsDispatcher::class);
    }

    protected function runner(): ScheduledReportRunner
    {
        return $this->service(ScheduledReportRunner::class);
    }

    protected function mailer(): RecordingMailer
    {
        return $this->service(RecordingMailer::class);
    }

    /**
     * @template T of object
     *
     * @param class-string<T>|string $id
     *
     * @return ($id is class-string<T> ? T : object)
     */
    protected function service(string $id): object
    {
        $container = $this->kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(ContainerInterface::class, $container);
        $service = $container->get($id);
        self::assertIsObject($service);

        return $service;
    }

    protected function claimOne(): RunScheduledReportMessage
    {
        $this->clock()->modify('+1 day');

        return $this->dispatcher()->claim(new DispatchDueReportsMessage())->runs[0];
    }
}
