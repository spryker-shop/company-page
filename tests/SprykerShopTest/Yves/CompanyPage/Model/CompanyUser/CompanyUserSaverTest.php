<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerShopTest\Yves\CompanyPage\Model\CompanyUser;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CompanyTransfer;
use Generated\Shared\Transfer\CompanyUserCollectionTransfer;
use Generated\Shared\Transfer\CompanyUserResponseTransfer;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use PHPUnit\Framework\Constraint\Callback;
use PHPUnit\Framework\MockObject\MockObject;
use SprykerShop\Yves\CompanyPage\Dependency\Client\CompanyPageToBusinessOnBehalfClientInterface;
use SprykerShop\Yves\CompanyPage\Dependency\Client\CompanyPageToCustomerClientInterface;
use SprykerShop\Yves\CompanyPage\Dependency\Client\CompanyPageToMessengerClientInterface;
use SprykerShop\Yves\CompanyPage\Form\CompanyUserAccountSelectorForm;
use SprykerShop\Yves\CompanyPage\Model\CompanyUser\CompanyUserSaver;

/**
 * Auto-generated group annotations
 *
 * @group SprykerShopTest
 * @group Yves
 * @group CompanyPage
 * @group Model
 * @group CompanyUser
 * @group CompanyUserSaverTest
 * Add your own group annotations below this line
 */
class CompanyUserSaverTest extends Unit
{
    protected const int ID_CUSTOMER = 1;

    protected const int ID_COMPANY_USER = 10;

    protected const int ID_COMPANY_USER_OTHER = 20;

    protected const string ERROR_COMPANY_NOT_ACTIVE = 'company_user.business_on_behalf.error.company_not_active';

    protected const string ERROR_COMPANY_USER_INVALID = 'company_user.business_on_behalf.error.company_user_invalid';

    /**
     * @dataProvider getNoCompanyChoiceDataProvider
     */
    public function testSaveCompanyUserUnsetsTheCompanyUserOfTheCustomerWhenNoCompanyIsSelected(mixed $selectedChoice): void
    {
        // Arrange
        $customerTransfer = (new CustomerTransfer())->setIdCustomer(static::ID_CUSTOMER);
        $customerClientMock = $this->createMock(CompanyPageToCustomerClientInterface::class);
        $customerClientMock->method('getCustomer')->willReturn($customerTransfer);
        $customerClientMock->method('getCustomerByEmail')->willReturnArgument(0);
        $businessOnBehalfClientMock = $this->createMock(CompanyPageToBusinessOnBehalfClientInterface::class);
        $messengerClientMock = $this->createMock(CompanyPageToMessengerClientInterface::class);

        // Expect
        $businessOnBehalfClientMock->expects($this->once())->method('unsetDefaultCompanyUser')->with($customerTransfer);
        $customerClientMock->expects($this->once())
            ->method('setCustomer')
            ->with($this->callback(fn (CustomerTransfer $sessionCustomerTransfer): bool => $sessionCustomerTransfer->getCompanyUserTransfer() === null));
        $messengerClientMock->expects($this->never())->method('addErrorMessage');

        // Act
        (new CompanyUserSaver($messengerClientMock, $customerClientMock, $businessOnBehalfClientMock))->saveCompanyUser(
            new CompanyUserCollectionTransfer(),
            [CompanyUserAccountSelectorForm::FIELD_COMPANY_USER_ACCOUNT_CHOICE => $selectedChoice],
        );
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function getNoCompanyChoiceDataProvider(): array
    {
        return [
            'no company selected' => [''],
            'no choice submitted' => [null],
        ];
    }

    public function testSaveCompanyUserPutsTheSelectedCompanyUserIntoTheSessionAndUnsetsTheDefaultWhenNotDefault(): void
    {
        // Arrange
        $customerTransfer = (new CustomerTransfer())->setIdCustomer(static::ID_CUSTOMER);
        $customerClientMock = $this->createCustomerClientMock($customerTransfer);
        $businessOnBehalfClientMock = $this->createMock(CompanyPageToBusinessOnBehalfClientInterface::class);
        $messengerClientMock = $this->createMock(CompanyPageToMessengerClientInterface::class);

        // Expect
        $businessOnBehalfClientMock->expects($this->once())->method('unsetDefaultCompanyUser')->with($customerTransfer);
        $businessOnBehalfClientMock->expects($this->never())->method('setDefaultCompanyUser');
        $customerClientMock->expects($this->once())->method('setCustomer')->with($this->callbackSessionCompanyUserIs(static::ID_COMPANY_USER));
        $messengerClientMock->expects($this->never())->method('addErrorMessage');

        // Act
        (new CompanyUserSaver($messengerClientMock, $customerClientMock, $businessOnBehalfClientMock))
            ->saveCompanyUser($this->createCompanyUserCollection(true), $this->createFormData(static::ID_COMPANY_USER));
    }

    public function testSaveCompanyUserSetsTheSelectedCompanyUserAsDefaultAndPutsItIntoTheSessionWhenDefault(): void
    {
        // Arrange
        $customerClientMock = $this->createCustomerClientMock((new CustomerTransfer())->setIdCustomer(static::ID_CUSTOMER));
        $businessOnBehalfClientMock = $this->createMock(CompanyPageToBusinessOnBehalfClientInterface::class);
        $messengerClientMock = $this->createMock(CompanyPageToMessengerClientInterface::class);

        // Expect
        $businessOnBehalfClientMock->expects($this->never())->method('unsetDefaultCompanyUser');
        $businessOnBehalfClientMock->expects($this->once())
            ->method('setDefaultCompanyUser')
            ->with($this->callback(fn (CompanyUserTransfer $companyUserTransfer): bool => $companyUserTransfer->getIdCompanyUser() === static::ID_COMPANY_USER))
            ->willReturnCallback(fn (CompanyUserTransfer $companyUserTransfer): CompanyUserResponseTransfer => (new CompanyUserResponseTransfer())->setCompanyUser($companyUserTransfer));
        $customerClientMock->expects($this->once())->method('setCustomer')->with($this->callbackSessionCompanyUserIs(static::ID_COMPANY_USER));
        $messengerClientMock->expects($this->never())->method('addErrorMessage');

        // Act
        (new CompanyUserSaver($messengerClientMock, $customerClientMock, $businessOnBehalfClientMock))
            ->saveCompanyUser($this->createCompanyUserCollection(true), $this->createFormData(static::ID_COMPANY_USER), true);
    }

    /**
     * @dataProvider getRejectedCompanyUserDataProvider
     */
    public function testSaveCompanyUserAddsAnErrorAndKeepsTheSessionWhenTheSelectedCompanyUserIsRejected(
        bool $isCompanyActive,
        int $idCompanyUserSelected,
        string $expectedErrorMessage
    ): void {
        // Arrange
        $customerClientMock = $this->createCustomerClientMock((new CustomerTransfer())->setIdCustomer(static::ID_CUSTOMER));
        $businessOnBehalfClientMock = $this->createMock(CompanyPageToBusinessOnBehalfClientInterface::class);
        $messengerClientMock = $this->createMock(CompanyPageToMessengerClientInterface::class);

        // Expect
        $businessOnBehalfClientMock->expects($this->never())->method('unsetDefaultCompanyUser');
        $businessOnBehalfClientMock->expects($this->never())->method('setDefaultCompanyUser');
        $customerClientMock->expects($this->never())->method('setCustomer');
        $errorMessages = [];
        $messengerClientMock->method('addErrorMessage')->willReturnCallback(function (string $message) use (&$errorMessages): void {
            $errorMessages[] = $message;
        });

        // Act
        (new CompanyUserSaver($messengerClientMock, $customerClientMock, $businessOnBehalfClientMock))
            ->saveCompanyUser($this->createCompanyUserCollection($isCompanyActive), $this->createFormData($idCompanyUserSelected));

        // Assert
        $this->assertContains($expectedErrorMessage, $errorMessages);
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function getRejectedCompanyUserDataProvider(): array
    {
        return [
            'company is not active' => [false, static::ID_COMPANY_USER, static::ERROR_COMPANY_NOT_ACTIVE],
            'company user is not in the collection' => [true, static::ID_COMPANY_USER_OTHER, static::ERROR_COMPANY_USER_INVALID],
        ];
    }

    public function testSaveCompanyUserAddsAnErrorWhenNoCustomerIsLoggedInAndNoCompanyIsSelected(): void
    {
        // Arrange
        $customerClientMock = $this->createCustomerClientMock(null);
        $businessOnBehalfClientMock = $this->createMock(CompanyPageToBusinessOnBehalfClientInterface::class);
        $messengerClientMock = $this->createMock(CompanyPageToMessengerClientInterface::class);

        // Expect
        $businessOnBehalfClientMock->expects($this->never())->method('unsetDefaultCompanyUser');
        $customerClientMock->expects($this->never())->method('setCustomer');
        $messengerClientMock->expects($this->once())->method('addErrorMessage')->with(static::ERROR_COMPANY_USER_INVALID);

        // Act
        (new CompanyUserSaver($messengerClientMock, $customerClientMock, $businessOnBehalfClientMock))
            ->saveCompanyUser(new CompanyUserCollectionTransfer(), [CompanyUserAccountSelectorForm::FIELD_COMPANY_USER_ACCOUNT_CHOICE => '']);
    }

    public function testSaveCompanyUserAddsAnErrorAndSavesNothingWhenNoCustomerIsLoggedInAndACompanyUserIsSelected(): void
    {
        // Arrange
        $customerClientMock = $this->createCustomerClientMock(null);
        $businessOnBehalfClientMock = $this->createMock(CompanyPageToBusinessOnBehalfClientInterface::class);
        $messengerClientMock = $this->createMock(CompanyPageToMessengerClientInterface::class);

        // Expect
        $businessOnBehalfClientMock->expects($this->never())->method('unsetDefaultCompanyUser');
        $businessOnBehalfClientMock->expects($this->never())->method('setDefaultCompanyUser');
        $customerClientMock->expects($this->never())->method('setCustomer');
        $messengerClientMock->expects($this->once())->method('addErrorMessage')->with(static::ERROR_COMPANY_USER_INVALID);

        // Act
        (new CompanyUserSaver($messengerClientMock, $customerClientMock, $businessOnBehalfClientMock))
            ->saveCompanyUser($this->createCompanyUserCollection(true), $this->createFormData(static::ID_COMPANY_USER));
    }

    protected function createCustomerClientMock(?CustomerTransfer $customerTransfer): CompanyPageToCustomerClientInterface&MockObject
    {
        $customerClientMock = $this->createMock(CompanyPageToCustomerClientInterface::class);
        $customerClientMock->method('getCustomer')->willReturn($customerTransfer);
        $customerClientMock->method('getCustomerByEmail')->willReturnArgument(0);

        return $customerClientMock;
    }

    protected function createCompanyUserCollection(bool $isCompanyActive): CompanyUserCollectionTransfer
    {
        return (new CompanyUserCollectionTransfer())->addCompanyUser(
            (new CompanyUserTransfer())
                ->setIdCompanyUser(static::ID_COMPANY_USER)
                ->setCompany((new CompanyTransfer())->setIsActive($isCompanyActive)),
        );
    }

    /**
     * @return array<string, string>
     */
    protected function createFormData(int $idCompanyUserSelected): array
    {
        return [CompanyUserAccountSelectorForm::FIELD_COMPANY_USER_ACCOUNT_CHOICE => (string)$idCompanyUserSelected];
    }

    protected function callbackSessionCompanyUserIs(int $idCompanyUser): Callback
    {
        return $this->callback(
            fn (CustomerTransfer $sessionCustomerTransfer): bool => $sessionCustomerTransfer->getIdCustomer() === static::ID_CUSTOMER
                && $sessionCustomerTransfer->getCompanyUserTransfer()?->getIdCompanyUser() === $idCompanyUser,
        );
    }
}
