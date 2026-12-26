<?php

/*
 * Copyright (c) 2025-2026 Lufox Digital GmbH
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace Netresearch\T3Cowriter\Tests\Functional\Site;

use Netresearch\T3Cowriter\Service\FieldSuggestion\RecordFinder;
use Netresearch\T3Cowriter\Service\RecordSite;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Yaml\Yaml;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * The writing dialog names the record it works on, of any table with a rich
 * text field. The site is looked up for each table TYPO3 knows; a table name
 * TYPO3 does not know is no record, and never reaches the database.
 */
#[CoversClass(RecordSite::class)]
#[CoversClass(RecordFinder::class)]
final class RecordSiteTest extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = ['rte_ckeditor'];

    protected array $testExtensionsToLoad = [
        'netresearch/nr-vault',
        'netresearch/nr-llm',
        'netresearch/t3-cowriter',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $directory = Environment::getConfigPath() . '/sites/main';
        GeneralUtility::mkdir_deep($directory);
        GeneralUtility::writeFile($directory . '/config.yaml', Yaml::dump([
            'rootPageId' => 1,
            'base'       => 'https://example.org/',
            'languages'  => [
                ['languageId' => 0, 'title' => 'English', 'locale' => 'en_US.UTF-8', 'base' => '/'],
            ],
        ], 99, 2));
        $this->importCSVDataSet(__DIR__ . '/Fixtures/record_site.csv');
    }

    #[Test]
    public function aRecordOfAnotherTableBelongsToTheSiteOfItsPage(): void
    {
        self::assertSame('main', $this->subject()->identifierFor(['table' => 'sys_category', 'uid' => 7, 'field' => 'description']));
    }

    #[Test]
    public function aTableTypo3DoesNotKnowHasNoSite(): void
    {
        self::assertNull($this->subject()->identifierFor(['table' => 'tx_missing_item', 'uid' => 7, 'field' => 'bodytext']));
    }

    private function subject(): RecordSite
    {
        return new RecordSite(
            new RecordFinder(GeneralUtility::makeInstance(ConnectionPool::class)),
            $this->get(SiteFinder::class),
        );
    }
}
