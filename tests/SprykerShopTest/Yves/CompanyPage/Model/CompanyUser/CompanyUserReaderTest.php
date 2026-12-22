<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerShopTest\Yves\CompanyPage\Model\CompanyUser;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CompanyUserCollectionTransfer;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use PHPUnit\Framework\MockObject\MockObject;
use SprykerShop\Yves\CompanyPage\CompanyPageConfig;
use SprykerShop\Yves\CompanyPage\CompanyPageFactory;
use SprykerShop\Yves\CompanyPage\Dependency\Client\CompanyPageToCompanyUserClientInterface;
use SprykerShop\Yves\CompanyPage\Form\CompanyUserAccountSelectorForm;
use SprykerShop\Yves\CompanyPage\Model\CompanyUser\CompanyUserReader;

/**
 * Auto-generated group annotations
 *
 * @group SprykerShopTest
 * @group Yves
 * @group CompanyPage
 * @group Model
 * @group CompanyUser
 * @group CompanyUserReaderTest
 * Add your own group annotations below this line
 */
class CompanyUserReaderTest extends Unit
{
    protected const int MAX_PER_PAGE = 2;

    protected const int NO_LIMIT = 0;

    protected const string SEARCH_SUFFIX = 'Qz8Wv';

    protected const int SEARCH_RESULT_LIMIT = 10;

    protected const int SEARCH_TERM_MAX_LENGTH = 100;

    protected const int ID_COMPANY_USER_FIRST = 1;

    protected const int ID_COMPANY_USER_SECOND = 2;

    protected const int ID_COMPANY_USER_NOT_ON_PAGE = 3;

    /**
     * @var \SprykerShopTest\Yves\CompanyPage\CompanyPageTester
     */
    protected $tester;

    public function testGetSelectableCompanyUserCollectionReturnsCompanyUsersUpToTheLimit(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $companyUserIds = $this->tester->haveActiveCompanyUsers($customerTransfer, ['Alpha', 'Beta', 'Gamma']);

        // Act
        $companyUserCollectionTransfer = $this->getSelectableCompanyUserCollection(static::MAX_PER_PAGE, $customerTransfer, []);

        // Assert
        $this->assertSame(array_slice($companyUserIds, 0, static::MAX_PER_PAGE), $this->extractCompanyUserIds($companyUserCollectionTransfer));
    }

    public function testGetSelectableCompanyUserCollectionAddsTheRequiredCompanyUserOfTheCustomerOnly(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $companyUserIds = $this->tester->haveActiveCompanyUsers($customerTransfer, ['Alpha', 'Beta', 'Gamma']);
        $idForeignCompanyUser = $this->tester->haveActiveCompanyUsers($this->tester->haveCustomer(), ['Foreign'])[0];

        // Act
        $companyUserCollectionTransfer = $this->getSelectableCompanyUserCollection(
            static::MAX_PER_PAGE,
            $customerTransfer,
            [$companyUserIds[2], $idForeignCompanyUser, null],
        );

        // Assert
        $this->assertEqualsCanonicalizing($companyUserIds, $this->extractCompanyUserIds($companyUserCollectionTransfer));
    }

    public function testGetSelectableCompanyUserCollectionReturnsAllCompanyUsersOfTheCustomerWhenThereIsNoLimit(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $companyUserIds = $this->tester->haveActiveCompanyUsers($customerTransfer, ['Alpha', 'Beta', 'Gamma']);
        $this->tester->haveActiveCompanyUsers($this->tester->haveCustomer(), ['Foreign']);

        // Act
        $companyUserCollectionTransfer = $this->getSelectableCompanyUserCollection(static::NO_LIMIT, $customerTransfer, []);

        // Assert
        $this->assertEqualsCanonicalizing($companyUserIds, $this->extractCompanyUserIds($companyUserCollectionTransfer));
    }

    /**
     * @dataProvider getSearchOnServerDataProvider
     *
     * @param list<string> $companyNames
     */
    public function testIsSearchOnServerRequiredReturnsTrueOnlyWhenTheCustomerHasMoreCompanyUsersThanTheLimit(
        array $companyNames,
        bool $expectedIsSearchOnServerRequired
    ): void {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $this->tester->haveActiveCompanyUsers($customerTransfer, $companyNames);
        $companyUserReader = $this->createCompanyUserReader(static::MAX_PER_PAGE);
        $firstCompanyUserCollectionTransfer = $companyUserReader->getFirstCompanyUserCollection($customerTransfer);

        // Act
        $isSearchOnServerRequired = $companyUserReader->isSearchOnServerRequired($firstCompanyUserCollectionTransfer);

        // Assert
        $this->assertSame($expectedIsSearchOnServerRequired, $isSearchOnServerRequired);
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function getSearchOnServerDataProvider(): array
    {
        return [
            'more company users than the limit' => [['Alpha', 'Beta', 'Gamma'], true],
            'as many company users as the limit' => [['Alpha', 'Beta'], false],
        ];
    }

    /**
     * @dataProvider getSearchTermDataProvider
     *
     * @param list<string> $expectedCompanyNames
     */
    public function testSearchCompanyUsersReturnsCompanyUsersOfTheCustomerWhoseCompanyOrBusinessUnitNameContainsTheSearchTerm(
        string $searchTerm,
        array $expectedCompanyNames
    ): void {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $this->tester->haveActiveCompanyUsers($customerTransfer, ['Hotel ' . static::SEARCH_SUFFIX, 'Restaurant', 'Bakery']);
        $this->tester->haveActiveCompanyUsers($this->tester->haveCustomer(), ['Foreign hotel ' . static::SEARCH_SUFFIX]);

        // Act
        $companyUserCollectionTransfer = $this->createCompanyUserReader(static::MAX_PER_PAGE)
            ->searchCompanyUsers($customerTransfer, $searchTerm);

        // Assert
        $this->assertEqualsCanonicalizing($expectedCompanyNames, $this->extractCompanyNames($companyUserCollectionTransfer));
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function getSearchTermDataProvider(): array
    {
        return [
            'company name, other letter case' => [strtoupper('hotel ' . static::SEARCH_SUFFIX), ['Hotel ' . static::SEARCH_SUFFIX]],
            'business unit name' => ['Restaurant unit', ['Restaurant']],
            'no match' => ['Nothing-' . static::SEARCH_SUFFIX, []],
        ];
    }

    public function testSearchCompanyUsersReturnsTheFirstCompanyUsersOfTheCustomerUpToTheLimitWhenTheSearchTermIsBlank(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $companyUserIds = $this->tester->haveActiveCompanyUsers($customerTransfer, ['Alpha', 'Beta', 'Gamma']);
        $this->tester->haveActiveCompanyUsers($this->tester->haveCustomer(), ['Foreign']);

        // Act
        $companyUserCollectionTransfer = $this->createCompanyUserReader(static::MAX_PER_PAGE)
            ->searchCompanyUsers($customerTransfer, '  ');

        // Assert
        $this->assertSame(array_slice($companyUserIds, 0, static::MAX_PER_PAGE), $this->extractCompanyUserIds($companyUserCollectionTransfer));
    }

    public function testSearchCompanyUsersReturnsNotMoreCompanyUsersThanTheSearchResultLimit(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $this->tester->haveActiveCompanyUsers($customerTransfer, array_fill(0, static::SEARCH_RESULT_LIMIT + 2, 'Hotel ' . static::SEARCH_SUFFIX));

        // Act
        $companyUserCollectionTransfer = $this->createCompanyUserReader(static::NO_LIMIT)
            ->searchCompanyUsers($customerTransfer, static::SEARCH_SUFFIX);

        // Assert
        $this->assertCount(static::SEARCH_RESULT_LIMIT, $companyUserCollectionTransfer->getCompanyUsers());
    }

    public function testSearchCompanyUsersIgnoresTheCharactersOfTheSearchTermAfterTheMaximumLength(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $companyName = str_pad(static::SEARCH_SUFFIX, static::SEARCH_TERM_MAX_LENGTH, 'a');
        $this->tester->haveActiveCompanyUsers($customerTransfer, [$companyName]);

        // Act
        $companyUserCollectionTransfer = $this->createCompanyUserReader(static::NO_LIMIT)
            ->searchCompanyUsers($customerTransfer, $companyName . 'NotInTheName');

        // Assert
        $this->assertSame([$companyName], $this->extractCompanyNames($companyUserCollectionTransfer));
    }

    public function testGetSelectedCompanyUserCollectionReturnsOnlyTheSelectedCompanyUserLoadedByTheClient(): void
    {
        // Arrange
        $hydratedCompanyUserTransfer = (new CompanyUserTransfer())->setIdCompanyUser(static::ID_COMPANY_USER_SECOND)->setIsDefault(true);
        $companyUserClientMock = $this->createCompanyUserClientMock();
        $companyUserClientMock->expects($this->once())
            ->method('getCompanyUserById')
            ->with($this->callback(fn (CompanyUserTransfer $companyUserTransfer): bool => $companyUserTransfer->getIdCompanyUser() === static::ID_COMPANY_USER_SECOND))
            ->willReturn($hydratedCompanyUserTransfer);

        // Act
        $companyUserCollectionTransfer = $this->createCompanyUserReader(static::MAX_PER_PAGE, $companyUserClientMock)
            ->getSelectedCompanyUserCollection($this->createPageCompanyUserCollectionTransfer(), $this->createFormData((string)static::ID_COMPANY_USER_SECOND));

        // Assert
        $this->assertCount(1, $companyUserCollectionTransfer->getCompanyUsers());
        $this->assertSame($hydratedCompanyUserTransfer, $companyUserCollectionTransfer->getCompanyUsers()->offsetGet(0));
    }

    /**
     * @dataProvider getSelectionNotOnPageDataProvider
     */
    public function testGetSelectedCompanyUserCollectionReturnsAnEmptyCollectionWithoutLoadingWhenNoCompanyUserOfThePageIsSelected(mixed $selectedChoice): void
    {
        // Arrange
        $companyUserClientMock = $this->createCompanyUserClientMock();
        $companyUserClientMock->expects($this->never())->method('getCompanyUserById');

        // Act
        $companyUserCollectionTransfer = $this->createCompanyUserReader(static::MAX_PER_PAGE, $companyUserClientMock)
            ->getSelectedCompanyUserCollection($this->createPageCompanyUserCollectionTransfer(), $this->createFormData($selectedChoice));

        // Assert
        $this->assertCount(0, $companyUserCollectionTransfer->getCompanyUsers());
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function getSelectionNotOnPageDataProvider(): array
    {
        return [
            'no company selected' => [''],
            'no choice submitted' => [null],
            'company user of another page or customer' => [(string)static::ID_COMPANY_USER_NOT_ON_PAGE],
        ];
    }

    /**
     * @return list<int>
     */
    protected function extractCompanyUserIds(CompanyUserCollectionTransfer $companyUserCollectionTransfer): array
    {
        $companyUserIds = [];
        foreach ($companyUserCollectionTransfer->getCompanyUsers() as $companyUserTransfer) {
            $companyUserIds[] = $companyUserTransfer->getIdCompanyUserOrFail();
        }

        return $companyUserIds;
    }

    /**
     * @return list<string>
     */
    protected function extractCompanyNames(CompanyUserCollectionTransfer $companyUserCollectionTransfer): array
    {
        $companyNames = [];
        foreach ($companyUserCollectionTransfer->getCompanyUsers() as $companyUserTransfer) {
            $companyNames[] = $companyUserTransfer->getCompanyOrFail()->getNameOrFail();
        }

        return $companyNames;
    }

    /**
     * @param int $limit
     * @param \Generated\Shared\Transfer\CustomerTransfer $customerTransfer
     * @param array<int|null> $requiredCompanyUserIds
     *
     * @return \Generated\Shared\Transfer\CompanyUserCollectionTransfer
     */
    protected function getSelectableCompanyUserCollection(
        int $limit,
        CustomerTransfer $customerTransfer,
        array $requiredCompanyUserIds
    ): CompanyUserCollectionTransfer {
        $companyUserReader = $this->createCompanyUserReader($limit);

        return $companyUserReader->getSelectableCompanyUserCollection(
            $companyUserReader->getFirstCompanyUserCollection($customerTransfer),
            $customerTransfer,
            $requiredCompanyUserIds,
        );
    }

    protected function createCompanyUserReader(
        int $maxPerPage,
        ?CompanyPageToCompanyUserClientInterface $companyUserClient = null
    ): CompanyUserReader {
        $companyPageConfigMock = $this->createMock(CompanyPageConfig::class);
        $companyPageConfigMock->method('getCompanyUserSelectMaxPerPage')->willReturn($maxPerPage);

        return new CompanyUserReader(
            (new CompanyPageFactory())->getBusinessOnBehalfClient(),
            $companyPageConfigMock,
            $companyUserClient ?? $this->createCompanyUserClientMock(),
        );
    }

    protected function createCompanyUserClientMock(): CompanyPageToCompanyUserClientInterface&MockObject
    {
        return $this->createMock(CompanyPageToCompanyUserClientInterface::class);
    }

    protected function createPageCompanyUserCollectionTransfer(): CompanyUserCollectionTransfer
    {
        return (new CompanyUserCollectionTransfer())
            ->addCompanyUser((new CompanyUserTransfer())->setIdCompanyUser(static::ID_COMPANY_USER_FIRST))
            ->addCompanyUser((new CompanyUserTransfer())->setIdCompanyUser(static::ID_COMPANY_USER_SECOND));
    }

    /**
     * @return array<string, mixed>
     */
    protected function createFormData(mixed $selectedChoice): array
    {
        return [CompanyUserAccountSelectorForm::FIELD_COMPANY_USER_ACCOUNT_CHOICE => $selectedChoice];
    }
}
