<?php

namespace App\Tests\Integration;

use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Mailer\Messenger\SendEmailMessage;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;

final class SendTestEmailCommandTest extends KernelTestCase
{
    public function testEmailIsQueuedForTheWorkerInsteadOfSentDirectly(): void
    {
        self::bootKernel();
        $tester = new CommandTester((new Application(self::$kernel))->find('app:email:test'));

        $tester->execute(['to' => 'marc@test.fr']);

        $tester->assertCommandIsSuccessful();
        /** @var InMemoryTransport $async */
        $async = self::getContainer()->get('messenger.transport.async');
        self::assertCount(1, $async->getSent());
        self::assertInstanceOf(SendEmailMessage::class, $async->getSent()[0]->getMessage());
    }
}
