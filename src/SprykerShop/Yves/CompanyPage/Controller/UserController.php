<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerShop\Yves\CompanyPage\Controller;

use Generated\Shared\Transfer\CompanyUserCriteriaFilterTransfer;
use Generated\Shared\Transfer\CompanyUserResponseTransfer;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use Spryker\Yves\Kernel\PermissionAwareTrait;
use Spryker\Yves\Kernel\View\View;
use SprykerShop\Yves\CompanyPage\Form\CompanyUserForm;
use SprykerShop\Yves\CompanyPage\Plugin\Router\CompanyPageRouteProviderPlugin;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @method \SprykerShop\Yves\CompanyPage\CompanyPageFactory getFactory()
 */
class UserController extends AbstractCompanyController
{
    use PermissionAwareTrait;

    /**
     * @var string
     */
    public const COMPANY_USER_LIST_SORT_FIELD = 'id_company_user';

    /**
     * @var string
     */
    protected const SUCCESS_MESSAGE_COMPANY_USER_DELETE = 'company.account.company_user.delete.successful';

    /**
     * @var string
     */
    protected const SUCCESS_MESSAGE_COMPANY_USER_CREATE = 'company.account.company_user.create.successful';

    /**
     * @var string
     */
    protected const SUCCESS_MESSAGE_COMPANY_USER_UPDATE = 'company.account.company_user.update.successful';

    /**
     * @var string
     */
    protected const ERROR_MESSAGE_DELETE_COMPANY_USER = 'company.account.company_user.delete.error';

    /**
     * @var string
     */
    protected const ERROR_MESSAGE_DELETE_YOURSELF = 'company.account.company_user.delete.error.delete_yourself';

    /**
     * @var string
     */
    protected const ERROR_MESSAGE_COMPANY_USER_ASSIGN_EMPTY_ROLES = 'company.account.company_user.assign_roles.empty_roles.error';

    /**
     * @uses \Spryker\Client\CompanyUser\Plugin\Permission\SeeCompanyUsersPermissionPlugin
     *
     * @var string
     */
    protected const PERMISSION_SEE_COMPANY_USERS = 'SeeCompanyUsersPermissionPlugin';

    /**
     * @uses \Spryker\Shared\CompanyUser\Plugin\AddCompanyUserPermissionPlugin
     *
     * @var string
     */
    protected const PERMISSION_ADD_COMPANY_USERS = 'AddCompanyUserPermissionPlugin';

    /**
     * @uses \Spryker\Client\CompanyUser\Plugin\Permission\EditCompanyUsersPermissionPlugin
     *
     * @var string
     */
    protected const PERMISSION_EDIT_COMPANY_USERS = 'EditCompanyUsersPermissionPlugin';

    /**
     * @uses \Spryker\Client\CompanyUser\Plugin\Permission\DeleteCompanyUsersPermissionPlugin
     *
     * @var string
     */
    protected const PERMISSION_DELETE_COMPANY_USERS = 'DeleteCompanyUsersPermissionPlugin';

    /**
     * @param \Symfony\Component\HttpFoundation\Request $request
     *
     * @throws \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException
     *
     * @return \Spryker\Yves\Kernel\View\View|array
     */
    public function indexAction(Request $request)
    {
        if (!$this->can(static::PERMISSION_SEE_COMPANY_USERS)) {
            throw new AccessDeniedHttpException();
        }

        $viewData = $this->executeIndexAction($request);

        return $this->view($viewData, [], '@CompanyPage/views/user/user.twig');
    }

    protected function executeIndexAction(Request $request): array
    {
        $criteriaFilterTransfer = $this->createCompanyUserCriteriaFilterTransfer($request);

        $companyUserCollectionTransfer = $this->getFactory()
            ->getCompanyUserClient()
            ->getCompanyUserCollection($criteriaFilterTransfer);

        return [
            'pagination' => $companyUserCollectionTransfer->getPagination(),
            'companyUserCollection' => $companyUserCollectionTransfer->getCompanyUsers(),
            'currentCompanyUser' => $this->findCurrentCompanyUserTransfer(),
        ];
    }

    /**
     * @param \Symfony\Component\HttpFoundation\Request $request
     *
     * @return \Spryker\Yves\Kernel\View\View|\Symfony\Component\HttpFoundation\RedirectResponse|array
     */
    public function createAction(Request $request)
    {
        $response = $this->executeCreateAction($request);

        if (!is_array($response)) {
            return $response;
        }

        return $this->view($response, [], '@CompanyPage/views/user-create/user-create.twig');
    }

    /**
     * @param \Symfony\Component\HttpFoundation\Request $request
     *
     * @throws \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException
     * @throws \Symfony\Component\HttpKernel\Exception\NotFoundHttpException
     *
     * @return \Symfony\Component\HttpFoundation\RedirectResponse|array
     */
    protected function executeCreateAction(Request $request)
    {
        if (!$this->can(static::PERMISSION_ADD_COMPANY_USERS)) {
            throw new AccessDeniedHttpException();
        }

        $dataProvider = $this->getFactory()
            ->createCompanyPageFormFactory()
            ->createCompanyUserFormDataProvider();

        $companyUserFormOptions = $dataProvider->getOptions(
            $this->findCurrentCompanyUserTransfer()->getFkCompany(),
        );
        $companyUserForm = $this->getFactory()
            ->createCompanyPageFormFactory()
            ->getCompanyUserForm($companyUserFormOptions)
            ->handleRequest($request);

        if ($companyUserForm->isSubmitted() === false) {
            $data = $dataProvider->getData(
                $this->findCurrentCompanyUserTransfer()->getFkCompany(),
                null,
                $companyUserFormOptions,
            );

            if (!$this->isCurrentCustomerRelatedToCompany($data[CompanyUserForm::FIELD_FK_COMPANY])) {
                throw new NotFoundHttpException();
            }

            $companyUserForm->setData($data);
        }

        if ($companyUserForm->isSubmitted() === true && $companyUserForm->isValid() === true) {
            $data = $companyUserForm->getData();

            if (!$this->isCurrentCustomerRelatedToCompany($data[CompanyUserForm::FIELD_FK_COMPANY])) {
                throw new NotFoundHttpException();
            }

            $companyUserResponseTransfer = $this->createCompanyUser($data);

            if ($companyUserResponseTransfer->getIsSuccessful()) {
                $this->addSuccessMessage(static::SUCCESS_MESSAGE_COMPANY_USER_CREATE);

                return $this->redirectResponseInternal(CompanyPageRouteProviderPlugin::ROUTE_NAME_COMPANY_USER);
            }

            $this->processResponseMessages($companyUserResponseTransfer);
        }

        return [
            'companyUserForm' => $companyUserForm->createView(),
        ];
    }

    /**
     * @param \Symfony\Component\HttpFoundation\Request $request
     *
     * @throws \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException
     *
     * @return \Spryker\Yves\Kernel\View\View|\Symfony\Component\HttpFoundation\RedirectResponse|array
     */
    public function updateAction(Request $request)
    {
        if (!$this->can(static::PERMISSION_EDIT_COMPANY_USERS)) {
            throw new AccessDeniedHttpException();
        }

        $response = $this->executeUpdateAction($request);

        if (!is_array($response)) {
            return $response;
        }

        return $this->view($response, [], '@CompanyPage/views/user-update/user-update.twig');
    }

    /**
     * @param \Symfony\Component\HttpFoundation\Request $request
     *
     * @throws \Symfony\Component\HttpKernel\Exception\NotFoundHttpException
     *
     * @return \Symfony\Component\HttpFoundation\RedirectResponse|array
     */
    protected function executeUpdateAction(Request $request)
    {
        $idCompanyUser = $request->query->getInt('id');
        $idCompany = $this->findCurrentCompanyUserTransfer()->getFkCompany();

        $dataProvider = $this->getFactory()
            ->createCompanyPageFormFactory()
            ->createCompanyUserFormDataProvider();

        $companyUserForm = $this->getFactory()
            ->createCompanyPageFormFactory()
            ->getCompanyUserForm($dataProvider->getOptions($idCompany))
            ->handleRequest($request);

        if ($companyUserForm->isSubmitted() === false) {
            $companyUserTransfer = $this->findCompanyUserForCurrentCompany($idCompanyUser);

            if ($companyUserTransfer === null) {
                throw new NotFoundHttpException();
            }

            $companyUserForm->setData($dataProvider->mapCompanyUserTransferToFormData($companyUserTransfer));
        }

        if ($companyUserForm->isSubmitted() === true && $companyUserForm->isValid() === true) {
            $trustedCompanyUserTransfer = $this->findCompanyUserForCurrentCompany($idCompanyUser);

            if ($trustedCompanyUserTransfer === null) {
                throw new NotFoundHttpException();
            }

            $companyUserResponseTransfer = $this->updateCompanyUser($companyUserForm->getData(), $trustedCompanyUserTransfer);

            if ($companyUserResponseTransfer->getIsSuccessful()) {
                $this->addSuccessMessage(static::SUCCESS_MESSAGE_COMPANY_USER_UPDATE);

                return $this->redirectResponseInternal(CompanyPageRouteProviderPlugin::ROUTE_NAME_COMPANY_USER);
            }

            $this->processResponseMessages($companyUserResponseTransfer);
        }

        return [
            'companyUserForm' => $companyUserForm->createView(),
            'idCompanyUser' => $idCompanyUser,
        ];
    }

    /**
     * @param \Symfony\Component\HttpFoundation\Request $request
     *
     * @throws \Symfony\Component\HttpKernel\Exception\NotFoundHttpException
     * @throws \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException
     *
     * @return \Symfony\Component\HttpFoundation\RedirectResponse
     */
    public function deleteAction(Request $request)
    {
        if (!$this->can(static::PERMISSION_DELETE_COMPANY_USERS)) {
            throw new AccessDeniedHttpException();
        }

        $companyUserDeleteForm = $this->getFactory()
            ->createCompanyPageFormFactory()
            ->getCompanyUserDeleteForm(new CompanyUserTransfer())
            ->handleRequest($request);

        if (!$companyUserDeleteForm->isSubmitted() || !$companyUserDeleteForm->isValid()) {
            $this->addErrorMessage(static::ERROR_MESSAGE_DELETE_COMPANY_USER);

            return $this->redirectResponseInternal(CompanyPageRouteProviderPlugin::ROUTE_NAME_COMPANY_USER);
        }

        /** @var \Generated\Shared\Transfer\CompanyUserTransfer $submittedCompanyUserTransfer */
        $submittedCompanyUserTransfer = $companyUserDeleteForm->getData();
        $currentCompanyUserTransfer = $this->findCurrentCompanyUserTransfer();

        if (
            $currentCompanyUserTransfer
            && $currentCompanyUserTransfer->getIdCompanyUser() === $submittedCompanyUserTransfer->getIdCompanyUser()
        ) {
            $this->addErrorMessage(static::ERROR_MESSAGE_DELETE_YOURSELF);

            return $this->redirectResponseInternal(CompanyPageRouteProviderPlugin::ROUTE_NAME_COMPANY_USER);
        }

        $companyUserTransfer = $this->findCompanyUserForCurrentCompany((int)$submittedCompanyUserTransfer->getIdCompanyUser());

        if ($companyUserTransfer === null) {
            throw new NotFoundHttpException();
        }

        $companyUserResponseTransfer = $this->getFactory()
            ->getCompanyUserClient()
            ->deleteCompanyUser($companyUserTransfer);

        if ($companyUserResponseTransfer->getIsSuccessful()) {
            $this->addSuccessMessage(static::SUCCESS_MESSAGE_COMPANY_USER_DELETE);

            return $this->redirectResponseInternal(CompanyPageRouteProviderPlugin::ROUTE_NAME_COMPANY_USER);
        }

        $this->addErrorMessage(static::ERROR_MESSAGE_DELETE_COMPANY_USER);

        return $this->redirectResponseInternal(CompanyPageRouteProviderPlugin::ROUTE_NAME_COMPANY_USER);
    }

    public function confirmDeleteAction(Request $request): View
    {
        $viewData = $this->executeConfirmDeleteAction($request);

        return $this->view($viewData, [], '@CompanyPage/views/user-delete/user-delete.twig');
    }

    /**
     * @param \Symfony\Component\HttpFoundation\Request $request
     *
     * @throws \Symfony\Component\HttpKernel\Exception\NotFoundHttpException
     *
     * @return array
     */
    protected function executeConfirmDeleteAction(Request $request): array
    {
        $idCompanyUser = $request->query->getInt('id');

        $companyUserTransfer = $this->findCompanyUserForCurrentCompany($idCompanyUser);

        if ($companyUserTransfer === null) {
            throw new NotFoundHttpException();
        }

        $companyUserTransfer->requireCustomer();
        $customerTransfer = $companyUserTransfer->getCustomer();

        $companyUserDeleteForm = $this->getFactory()
            ->createCompanyPageFormFactory()
            ->getCompanyUserDeleteForm($companyUserTransfer);

        return [
            'idCompanyUser' => $idCompanyUser,
            'customer' => $customerTransfer,
            'companyUserDeleteForm' => $companyUserDeleteForm->createView(),
        ];
    }

    protected function createCompanyUserCriteriaFilterTransfer(Request $request): CompanyUserCriteriaFilterTransfer
    {
        $criteriaFilterTransfer = new CompanyUserCriteriaFilterTransfer();
        $criteriaFilterTransfer->setIdCompany($this->findCurrentCompanyUserTransfer()->getFkCompany());

        $filterTransfer = $this->createFilterTransfer(static::COMPANY_USER_LIST_SORT_FIELD);
        $criteriaFilterTransfer->setFilter($filterTransfer);

        $paginationTransfer = $this->createPaginationTransfer($request);
        $criteriaFilterTransfer->setPagination($paginationTransfer);

        return $criteriaFilterTransfer;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return \Generated\Shared\Transfer\CompanyUserResponseTransfer
     */
    protected function createCompanyUser(array $data): CompanyUserResponseTransfer
    {
        $data = $this->removeIdentityKeys($data);

        $companyUserTransfer = (new CompanyUserTransfer())
            ->fromArray($data, true)
            ->setFkCompany($this->findCurrentCompanyUserTransfer()->getFkCompany());

        $customerTransfer = (new CustomerTransfer())->fromArray($data, true);
        $customerTransfer->setSendPasswordToken(true);

        $companyUserTransfer->setCustomer($customerTransfer);

        return $this->getFactory()->getCompanyUserClient()->createCompanyUser($companyUserTransfer);
    }

    /**
     * @param array<string, mixed> $data
     * @param \Generated\Shared\Transfer\CompanyUserTransfer $trustedCompanyUserTransfer
     *
     * @return \Generated\Shared\Transfer\CompanyUserResponseTransfer
     */
    protected function updateCompanyUser(array $data, CompanyUserTransfer $trustedCompanyUserTransfer): CompanyUserResponseTransfer
    {
        $data = $this->removeIdentityKeys($data);

        $companyUserTransfer = (new CompanyUserTransfer())
            ->fromArray($data, true)
            ->setIdCompanyUser($trustedCompanyUserTransfer->getIdCompanyUser())
            ->setFkCompany($trustedCompanyUserTransfer->getFkCompany())
            ->setFkCustomer($trustedCompanyUserTransfer->getFkCustomer());

        $customerTransfer = (new CustomerTransfer())
            ->fromArray($data, true)
            ->setIdCustomer($trustedCompanyUserTransfer->getFkCustomer());

        $companyUserTransfer->setCustomer($customerTransfer);

        return $this->getFactory()->getCompanyUserClient()->updateCompanyUser($companyUserTransfer);
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    protected function removeIdentityKeys(array $data): array
    {
        unset(
            $data[CompanyUserForm::FIELD_ID_COMPANY_USER],
            $data[CompanyUserForm::FIELD_ID_CUSTOMER],
            $data[CompanyUserForm::FIELD_FK_CUSTOMER],
        );

        return $data;
    }
}
