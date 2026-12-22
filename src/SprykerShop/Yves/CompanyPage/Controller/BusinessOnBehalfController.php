<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerShop\Yves\CompanyPage\Controller;

use Generated\Shared\Transfer\CustomerTransfer;
use Spryker\Yves\Kernel\View\View;
use SprykerShop\Yves\CompanyPage\Form\CompanyUserAccountSelectorForm;
use SprykerShop\Yves\ShopApplication\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @method \SprykerShop\Yves\CompanyPage\CompanyPageFactory getFactory()
 * @method \SprykerShop\Yves\CompanyPage\CompanyPageConfig getConfig()
 */
class BusinessOnBehalfController extends AbstractController
{
    /**
     * @var string
     */
    protected const ERROR_COMPANY_NOT_ACTIVE = 'company_user.business_on_behalf.error.company_not_active';

    /**
     * @var string
     */
    protected const ERROR_COMPANY_USER_INVALID = 'company_user.business_on_behalf.error.company_user_invalid';

    protected const string PARAM_SEARCH_TERM = 'q';

    protected const string VIEW_PATH_USER_SELECT_SEARCH = '@CompanyPage/views/user-select-search/user-select-search.twig';

    public function selectCompanyUserAction(Request $request): View
    {
        $viewData = $this->executeSelectCompanyUserAction($request);

        return $this->view($viewData, [], '@CompanyPage/views/user-select/user-select.twig');
    }

    /**
     * @return array<string, mixed>
     */
    protected function executeSelectCompanyUserAction(Request $request): array
    {
        $customerTransfer = $this->getCustomerTransfer();

        $this->assertCompanyUserChangeAllowed($customerTransfer);

        $companyUserReader = $this->getFactory()->createCompanyUserReader();
        $companyUserAccountFormDataProvider = $this->getFactory()->createCompanyPageFormFactory()->createCompanyUserAccountDataProvider();
        $firstCompanyUserCollectionTransfer = $companyUserReader->getFirstCompanyUserCollection($customerTransfer);
        $activeCompanyUsers = $companyUserReader->getSelectableCompanyUserCollection(
            $firstCompanyUserCollectionTransfer,
            $customerTransfer,
            [$customerTransfer->getCompanyUserTransfer()?->getIdCompanyUser(), $this->getSubmittedIdCompanyUser($request)],
        );

        $companyUserAccountForm = $this->getFactory()
            ->createCompanyPageFormFactory()
            ->getCompanyUserAccountForm(
                $companyUserAccountFormDataProvider->getData($customerTransfer),
                $companyUserAccountFormDataProvider->getOptions($activeCompanyUsers, $customerTransfer),
            )
            ->handleRequest($request);

        if ($companyUserAccountForm->isSubmitted() && $companyUserAccountForm->isValid()) {
            $isDefault = $this->isDefaultFieldSelected($request);
            $selectedCompanyUsers = $companyUserReader->getSelectedCompanyUserCollection($activeCompanyUsers, $companyUserAccountForm->getData());
            $this->getFactory()->createCompanyUserSaver()->saveCompanyUser($selectedCompanyUsers, $companyUserAccountForm->getData(), $isDefault);
        }

        return [
            'form' => $companyUserAccountForm->createView(),
            'isSearchOnServer' => $companyUserReader->isSearchOnServerRequired($firstCompanyUserCollectionTransfer),
        ];
    }

    public function searchCompanyUserAction(Request $request): View
    {
        $customerTransfer = $this->getCustomerTransfer();

        $this->assertCompanyUserChangeAllowed($customerTransfer);

        $searchTerm = trim((string)$request->query->get(static::PARAM_SEARCH_TERM, ''));
        $companyUserCollectionTransfer = $this->getFactory()
            ->createCompanyUserReader()
            ->searchCompanyUsers($customerTransfer, $searchTerm);

        $companyUserChoices = $this->getFactory()
            ->createCompanyPageFormFactory()
            ->createCompanyUserAccountDataProvider()
            ->getCompanyUserChoices($companyUserCollectionTransfer);

        return $this->view([
            'companyUserChoices' => $companyUserChoices,
            'isNoCompanyChoiceShown' => $searchTerm === '',
        ], [], static::VIEW_PATH_USER_SELECT_SEARCH);
    }

    /**
     * @throws \Symfony\Component\HttpKernel\Exception\NotFoundHttpException
     */
    protected function getCustomerTransfer(): CustomerTransfer
    {
        $customerTransfer = $this->getFactory()->getCustomerClient()->getCustomer();
        if ($customerTransfer === null) {
            throw new NotFoundHttpException('You are not allowed to access this page.');
        }

        return $customerTransfer;
    }

    protected function getSubmittedIdCompanyUser(Request $request): ?int
    {
        $formData = $request->request->all(CompanyUserAccountSelectorForm::FORM_NAME);
        $idCompanyUser = $formData[CompanyUserAccountSelectorForm::FIELD_COMPANY_USER_ACCOUNT_CHOICE] ?? null;

        if (!is_string($idCompanyUser) || !ctype_digit($idCompanyUser)) {
            return null;
        }

        return (int)$idCompanyUser;
    }

    protected function isDefaultFieldSelected(Request $request): bool
    {
        $isDefault = false;
        if (!$request->request->has(CompanyUserAccountSelectorForm::FORM_NAME)) {
            return $isDefault;
        }

        $data = $request->request->all(CompanyUserAccountSelectorForm::FORM_NAME) ?: null;
        if (!empty($data[CompanyUserAccountSelectorForm::FIELD_IS_DEFAULT])) {
            $isDefault = true;
        }

        return $isDefault;
    }

    /**
     * @param \Generated\Shared\Transfer\CustomerTransfer $customerTransfer
     *
     * @throws \Symfony\Component\HttpKernel\Exception\NotFoundHttpException
     *
     * @return void
     */
    protected function assertCompanyUserChangeAllowed(CustomerTransfer $customerTransfer): void
    {
        $isAllowed = $this->getFactory()
            ->getBusinessOnBehalfClient()
            ->isCompanyUserChangeAllowed($customerTransfer);

        if (!$isAllowed) {
            throw new NotFoundHttpException('You are not allowed to access this page.');
        }
    }
}
