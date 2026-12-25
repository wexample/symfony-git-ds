<?php

declare(strict_types=1);

namespace Wexample\SymfonyGitDs\Tests\Unit\Twig;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\RequestStack;
use Wexample\SymfonyGit\Interface\GitActivityProviderInterface;
use Wexample\SymfonyGit\Service\GitActivityService;
use Wexample\SymfonyGitDs\Twig\GitActivityExtension;
use Wexample\SymfonyLoader\Twig\ComponentsExtension;

class GitActivityExtensionTest extends TestCase
{
    public function testTheYearIsReadOnceForAPageAndAgainForTheNext(): void
    {
        $provider = new class () implements GitActivityProviderInterface {
            public int $asked = 0;

            public function getRepositoryNames(): array
            {
                return ['site'];
            }

            public function getDailyCommits(DateTimeImmutable $from, DateTimeImmutable $to): array
            {
                ++$this->asked;

                return [(new DateTimeImmutable('today'))->format('Y-m-d') => 3];
            }
        };

        $extension = new GitActivityExtension(
            $this->createStub(ComponentsExtension::class),
            new GitActivityService([$provider]),
            new RequestStack(),
        );

        // A page prints the figures, then draws the calendar: the same year,
        // asked of the providers once.
        $figures = $extension->gitActivity();
        $this->assertSame(3, $figures->getCommits());
        $this->assertSame($figures, $extension->gitActivity());
        $this->assertSame(1, $provider->asked);

        // The next request reads it anew.
        $extension->reset();
        $this->assertSame(3, $extension->gitActivity()->getCommits());
        $this->assertSame(2, $provider->asked);
    }
}
