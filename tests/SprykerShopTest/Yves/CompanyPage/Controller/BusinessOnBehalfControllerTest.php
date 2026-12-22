<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerShopTest\Yves\CompanyPage\Controller;

use Codeception\Test\Unit;
use Generated\Shared\Transfer\CompanyUserCollectionTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use PHPUnit\Framework\MockObject\MockObject;
use SprykerShop\Yves\CompanyPage\CompanyPageConfig;
use SprykerShop\Yves\CompanyPage\CompanyPageFactory;
use SprykerShop\Yves\CompanyPage\Controller\BusinessOnBehalfController;
use SprykerShop\Yves\CompanyPage\Dependency\Client\CompanyPageToBusinessOnBehalfClientInterface;
use SprykerShop\Yves\CompanyPage\Dependency\Client\CompanyPageToCustomerClientInterface;
use SprykerShop\Yves\CompanyPage\Dependency\Client\CompanyPageToMessengerClientInterface;
use SprykerShop\Yves\CompanyPage\Form\CompanyUserAccountSelectorForm;
use SprykerShop\Yves\CompanyPage\Form\FormFactory;
use SprykerShop\Yves\CompanyPage\Model\CompanyUser\CompanyUserReader;
use SprykerShop\Yves\CompanyPage\Model\CompanyUser\CompanyUserSaver;
use SprykerShop\Yves\CompanyPage\Model\CompanyUser\CompanyUserSaverInterface;
use Symfony\Component\Form\Extension\HttpFoundation\HttpFoundationExtension;
use Symfony\Component\Form\Forms;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Auto-generated group annotations
 *
 * @group SprykerShopTest
 * @group Yves
 * @group CompanyPage
 * @group Controller
 * @group BusinessOnBehalfControllerTest
 * Add your own group annotations below this line
 */
class BusinessOnBehalfControllerTest extends Unit
{
    protected const int MAX_PER_PAGE = 2;

    protected const string SEARCH_SUFFIX = 'Kx3Pt';

    protected const string PARAM_SEARCH_TERM = 'q';

    protected const string URL_SELECT = '/company/user/select';

    /**
     * @var \SprykerShopTest\Yves\CompanyPage\CompanyPageTester
     */
    protected $tester;

    public function testSearchCompanyUserActionReturnsTheMatchingCompanyUsersOfTheCustomerOnly(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $companyUserIds = $this->tester->haveActiveCompanyUsers($customerTransfer, ['Hotel ' . static::SEARCH_SUFFIX, 'Bakery']);
        $this->tester->haveActiveCompanyUsers($this->tester->haveCustomer(), ['Foreign hotel ' . static::SEARCH_SUFFIX]);
        $request = Request::create(static::URL_SELECT, Request::METHOD_GET, [static::PARAM_SEARCH_TERM => 'hotel ' . static::SEARCH_SUFFIX]);

        // Act
        $view = $this->createControllerMock($customerTransfer)->searchCompanyUserAction($request);

        // Assert
        $this->assertSame(
            [
                'companyUserChoices' => [sprintf('Hotel %1$s / Hotel %1$s unit', static::SEARCH_SUFFIX) => $companyUserIds[0]],
                'isNoCompanyChoiceShown' => false,
            ],
            $view->getData(),
        );
    }

    public function testSearchCompanyUserActionReturnsTheFirstCompanyUsersAndTheNoCompanyChoiceWhenTheSearchTermIsBlank(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $companyUserIds = $this->tester->haveActiveCompanyUsers($customerTransfer, ['Alpha', 'Beta', 'Gamma']);
        $request = Request::create(static::URL_SELECT, Request::METHOD_GET, [static::PARAM_SEARCH_TERM => '  ']);

        // Act
        $view = $this->createControllerMock($customerTransfer)->searchCompanyUserAction($request);

        // Assert
        $this->assertSame(array_slice($companyUserIds, 0, static::MAX_PER_PAGE), array_values($view->getData()['companyUserChoices']));
        $this->assertTrue($view->getData()['isNoCompanyChoiceShown']);
    }

    public function testSearchCompanyUserActionThrowsNotFoundWhenNoCustomerIsLoggedIn(): void
    {
        // Expect
        $this->expectException(NotFoundHttpException::class);

        // Act
        $this->createControllerMock(null)->searchCompanyUserAction(Request::create(static::URL_SELECT));
    }

    public function testSelectCompanyUserActionThrowsNotFoundWhenTheCompanyUserChangeIsNotAllowed(): void
    {
        // Arrange
        $businessOnBehalfClientMock = $this->createMock(CompanyPageToBusinessOnBehalfClientInterface::class);
        $businessOnBehalfClientMock->method('isCompanyUserChangeAllowed')->willReturn(false);

        // Expect
        $this->expectException(NotFoundHttpException::class);

        // Act
        $this->createControllerMock($this->tester->haveCustomer(), null, $businessOnBehalfClientMock)
            ->selectCompanyUserAction(Request::create(static::URL_SELECT));
    }

    public function testSelectCompanyUserActionSavesTheSubmittedCompanyUserOfTheCustomerThatIsNotAmongTheFirstCompanyUsers(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $companyUserIds = $this->tester->haveActiveCompanyUsers($customerTransfer, ['Alpha', 'Beta', 'Gamma']);
        $companyUserSaverMock = $this->createMock(CompanyUserSaverInterface::class);

        // Expect
        $companyUserSaverMock->expects($this->once())
            ->method('saveCompanyUser')
            ->with($this->callback(fn (CompanyUserCollectionTransfer $companyUserCollectionTransfer): bool => $this->extractCompanyUserIds($companyUserCollectionTransfer) === [$companyUserIds[2]]));

        // Act
        $this->createControllerMock($customerTransfer, $companyUserSaverMock)
            ->selectCompanyUserAction($this->createSubmitRequest($companyUserIds[2]));
    }

    public function testSelectCompanyUserActionDoesNotSaveTheSubmittedCompanyUserOfAnotherCustomer(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $this->tester->haveActiveCompanyUsers($customerTransfer, ['Alpha', 'Beta', 'Gamma']);
        $idForeignCompanyUser = $this->tester->haveActiveCompanyUsers($this->tester->haveCustomer(), ['Foreign'])[0];
        $customerClientMock = $this->createMock(CompanyPageToCustomerClientInterface::class);
        $businessOnBehalfClientMock = $this->createMock(CompanyPageToBusinessOnBehalfClientInterface::class);

        // Expect
        $customerClientMock->expects($this->never())->method('setCustomer');
        $businessOnBehalfClientMock->expects($this->never())->method('setDefaultCompanyUser');
        $businessOnBehalfClientMock->expects($this->never())->method('unsetDefaultCompanyUser');

        // Act
        $view = $this->createControllerMock(
            $customerTransfer,
            new CompanyUserSaver($this->createMock(CompanyPageToMessengerClientInterface::class), $customerClientMock, $businessOnBehalfClientMock),
        )->selectCompanyUserAction($this->createSubmitRequest($idForeignCompanyUser));

        // Assert
        $this->assertFalse($view->getData()['form']->vars['valid']);
    }

    public function testSelectCompanyUserActionOffersTheNoCompanyChoiceFirst(): void
    {
        // Arrange
        $customerTransfer = $this->tester->haveCustomer();
        $this->tester->haveActiveCompanyUsers($customerTransfer, ['Alpha']);

        // Act
        $view = $this->createControllerMock($customerTransfer)->selectCompanyUserAction(Request::create(static::URL_SELECT));

        // Assert
        $choiceView = $view->getData()['form'][CompanyUserAccountSelectorForm::FIELD_COMPANY_USER_ACCOUNT_CHOICE]->vars['choices'][0];
        $this->assertSame(['company_user.no_company', ''], [$choiceView->label, $choiceView->value]);
    }

    protected function createSubmitRequest(int $idCompanyUser): Request
    {
        return Request::create(static::URL_SELECT, Request::METHOD_POST, [
            CompanyUserAccountSelectorForm::FORM_NAME => [
                CompanyUserAccountSelectorForm::FIELD_COMPANY_USER_ACCOUNT_CHOICE => (string)$idCompanyUser,
            ],
        ]);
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

    protected function createControllerMock(
        ?CustomerTransfer $customerTransfer,
        ?CompanyUserSaverInterface $companyUserSaver = null,
        ?CompanyPageToBusinessOnBehalfClientInterface $businessOnBehalfClient = null
    ): BusinessOnBehalfController {
        $businessOnBehalfClient ??= (new CompanyPageFactory())->getBusinessOnBehalfClient();

        $customerClientMock = $this->createMock(CompanyPageToCustomerClientInterface::class);
        $customerClientMock->method('getCustomer')->willReturn($customerTransfer);

        $factoryMock = $this->createPartialMock(CompanyPageFactory::class, [
            'getCustomerClient',
            'getBusinessOnBehalfClient',
            'getCompanyUserClient',
            'createCompanyPageFormFactory',
            'createCompanyUserReader',
            'createCompanyUserSaver',
        ]);
        $factoryMock->method('getCustomerClient')->willReturn($customerClientMock);
        $factoryMock->method('getBusinessOnBehalfClient')->willReturn($businessOnBehalfClient);
        $factoryMock->method('getCompanyUserClient')->willReturn((new CompanyPageFactory())->getCompanyUserClient());
        $factoryMock->method('createCompanyPageFormFactory')->willReturn($this->createFormFactoryMock($businessOnBehalfClient));
        $factoryMock->method('createCompanyUserReader')->willReturn($this->createCompanyUserReader($businessOnBehalfClient));
        $factoryMock->method('createCompanyUserSaver')->willReturn($companyUserSaver ?? $this->createMock(CompanyUserSaverInterface::class));

        $controllerMock = $this->createPartialMock(BusinessOnBehalfController::class, ['getFactory']);
        $controllerMock->method('getFactory')->willReturn($factoryMock);

        return $controllerMock;
    }

    protected function createFormFactoryMock(CompanyPageToBusinessOnBehalfClientInterface $businessOnBehalfClient): FormFactory&MockObject
    {
        $formFactoryMock = $this->createPartialMock(FormFactory::class, ['getFormFactory', 'getBusinessOnBehalfClient']);
        $formFactoryMock->method('getBusinessOnBehalfClient')->willReturn($businessOnBehalfClient);
        $formFactoryMock->method('getFormFactory')->willReturn(
            Forms::createFormFactoryBuilder()->addExtension(new HttpFoundationExtension())->getFormFactory(),
        );

        return $formFactoryMock;
    }

    protected function createCompanyUserReader(CompanyPageToBusinessOnBehalfClientInterface $businessOnBehalfClient): CompanyUserReader
    {
        $companyPageConfigMock = $this->createMock(CompanyPageConfig::class);
        $companyPageConfigMock->method('getCompanyUserSelectMaxPerPage')->willReturn(static::MAX_PER_PAGE);

        return new CompanyUserReader($businessOnBehalfClient, $companyPageConfigMock, (new CompanyPageFactory())->getCompanyUserClient());
    }
}
