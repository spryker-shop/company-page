<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerShop\Yves\CompanyPage\Model\CompanyUser;

use Generated\Shared\Transfer\CompanyUserCollectionTransfer;
use Generated\Shared\Transfer\CompanyUserConditionsTransfer;
use Generated\Shared\Transfer\CompanyUserCriteriaTransfer;
use Generated\Shared\Transfer\CompanyUserTransfer;
use Generated\Shared\Transfer\CustomerTransfer;
use SprykerShop\Yves\CompanyPage\CompanyPageConfig;
use SprykerShop\Yves\CompanyPage\Dependency\Client\CompanyPageToBusinessOnBehalfClientInterface;
use SprykerShop\Yves\CompanyPage\Dependency\Client\CompanyPageToCompanyUserClientInterface;
use SprykerShop\Yves\CompanyPage\Form\CompanyUserAccountSelectorForm;

class CompanyUserReader implements CompanyUserReaderInterface
{
    protected const int SEARCH_RESULT_LIMIT = 10;

    protected const int SEARCH_TERM_MAX_LENGTH = 100;

    public function __construct(
        protected CompanyPageToBusinessOnBehalfClientInterface $businessOnBehalfClient,
        protected CompanyPageConfig $companyPageConfig,
        protected CompanyPageToCompanyUserClientInterface $companyUserClient
    ) {
    }

    public function getFirstCompanyUserCollection(CustomerTransfer $customerTransfer): CompanyUserCollectionTransfer
    {
        $companyUserCriteriaTransfer = $this->createCompanyUserCriteriaTransfer($customerTransfer);

        $limit = $this->companyPageConfig->getCompanyUserSelectMaxPerPage();
        if ($limit > 0) {
            $companyUserCriteriaTransfer->setLimit($limit + 1);
        }

        return $this->businessOnBehalfClient->getCompanyUserCollection($companyUserCriteriaTransfer);
    }

    public function isSearchOnServerRequired(CompanyUserCollectionTransfer $firstCompanyUserCollectionTransfer): bool
    {
        $limit = $this->companyPageConfig->getCompanyUserSelectMaxPerPage();

        return $limit > 0 && $firstCompanyUserCollectionTransfer->getCompanyUsers()->count() > $limit;
    }

    /**
     * @param \Generated\Shared\Transfer\CompanyUserCollectionTransfer $firstCompanyUserCollectionTransfer
     * @param \Generated\Shared\Transfer\CustomerTransfer $customerTransfer
     * @param array<int|null> $requiredCompanyUserIds
     *
     * @return \Generated\Shared\Transfer\CompanyUserCollectionTransfer
     */
    public function getSelectableCompanyUserCollection(
        CompanyUserCollectionTransfer $firstCompanyUserCollectionTransfer,
        CustomerTransfer $customerTransfer,
        array $requiredCompanyUserIds
    ): CompanyUserCollectionTransfer {
        $companyUserCollectionTransfer = new CompanyUserCollectionTransfer();
        $limit = $this->companyPageConfig->getCompanyUserSelectMaxPerPage();

        foreach ($firstCompanyUserCollectionTransfer->getCompanyUsers() as $companyUserTransfer) {
            if ($limit > 0 && $companyUserCollectionTransfer->getCompanyUsers()->count() >= $limit) {
                break;
            }

            $companyUserCollectionTransfer->addCompanyUser($companyUserTransfer);
        }

        return $this->addMissingCompanyUsers($companyUserCollectionTransfer, $customerTransfer, $requiredCompanyUserIds);
    }

    /**
     * @param \Generated\Shared\Transfer\CompanyUserCollectionTransfer $companyUserCollectionTransfer
     * @param array<string, mixed> $formData
     *
     * @return \Generated\Shared\Transfer\CompanyUserCollectionTransfer
     */
    public function getSelectedCompanyUserCollection(
        CompanyUserCollectionTransfer $companyUserCollectionTransfer,
        array $formData
    ): CompanyUserCollectionTransfer {
        $idCompanyUserSelected = (int)$formData[CompanyUserAccountSelectorForm::FIELD_COMPANY_USER_ACCOUNT_CHOICE];

        foreach ($companyUserCollectionTransfer->getCompanyUsers() as $companyUserTransfer) {
            if ($companyUserTransfer->getIdCompanyUser() !== $idCompanyUserSelected) {
                continue;
            }

            return (new CompanyUserCollectionTransfer())->addCompanyUser(
                $this->companyUserClient->getCompanyUserById((new CompanyUserTransfer())->setIdCompanyUser($idCompanyUserSelected)),
            );
        }

        return new CompanyUserCollectionTransfer();
    }

    public function searchCompanyUsers(CustomerTransfer $customerTransfer, string $searchTerm): CompanyUserCollectionTransfer
    {
        $searchTerm = mb_substr(trim($searchTerm), 0, static::SEARCH_TERM_MAX_LENGTH);
        if ($searchTerm === '') {
            return $this->getFirstPageCompanyUserCollection($customerTransfer);
        }

        $companyUserCriteriaTransfer = $this->createCompanyUserCriteriaTransfer($customerTransfer)
            ->setLimit(static::SEARCH_RESULT_LIMIT);
        $companyUserCriteriaTransfer->getCompanyUserConditionsOrFail()->setSearchTerm($searchTerm);

        return $this->businessOnBehalfClient->getCompanyUserCollection($companyUserCriteriaTransfer);
    }

    /**
     * @param \Generated\Shared\Transfer\CompanyUserCollectionTransfer $companyUserCollectionTransfer
     * @param \Generated\Shared\Transfer\CustomerTransfer $customerTransfer
     * @param array<int|null> $requiredCompanyUserIds
     *
     * @return \Generated\Shared\Transfer\CompanyUserCollectionTransfer
     */
    protected function addMissingCompanyUsers(
        CompanyUserCollectionTransfer $companyUserCollectionTransfer,
        CustomerTransfer $customerTransfer,
        array $requiredCompanyUserIds
    ): CompanyUserCollectionTransfer {
        $loadedCompanyUserIds = array_map(
            static fn (CompanyUserTransfer $companyUserTransfer): ?int => $companyUserTransfer->getIdCompanyUser(),
            $companyUserCollectionTransfer->getCompanyUsers()->getArrayCopy(),
        );
        $missingCompanyUserIds = array_values(array_diff(array_filter($requiredCompanyUserIds), $loadedCompanyUserIds));

        if (!$missingCompanyUserIds) {
            return $companyUserCollectionTransfer;
        }

        $companyUserCriteriaTransfer = $this->createCompanyUserCriteriaTransfer($customerTransfer);
        $companyUserCriteriaTransfer->getCompanyUserConditionsOrFail()->setCompanyUserIds($missingCompanyUserIds);

        $missingCompanyUserCollectionTransfer = $this->businessOnBehalfClient->getCompanyUserCollection($companyUserCriteriaTransfer);
        foreach ($missingCompanyUserCollectionTransfer->getCompanyUsers() as $companyUserTransfer) {
            $companyUserCollectionTransfer->addCompanyUser($companyUserTransfer);
        }

        return $companyUserCollectionTransfer;
    }

    protected function getFirstPageCompanyUserCollection(CustomerTransfer $customerTransfer): CompanyUserCollectionTransfer
    {
        $companyUserCriteriaTransfer = $this->createCompanyUserCriteriaTransfer($customerTransfer);

        $limit = $this->companyPageConfig->getCompanyUserSelectMaxPerPage();
        if ($limit > 0) {
            $companyUserCriteriaTransfer->setLimit($limit);
        }

        return $this->businessOnBehalfClient->getCompanyUserCollection($companyUserCriteriaTransfer);
    }

    protected function createCompanyUserCriteriaTransfer(CustomerTransfer $customerTransfer): CompanyUserCriteriaTransfer
    {
        return (new CompanyUserCriteriaTransfer())->setCompanyUserConditions(
            (new CompanyUserConditionsTransfer())->addIdCustomer($customerTransfer->getIdCustomerOrFail()),
        );
    }
}
