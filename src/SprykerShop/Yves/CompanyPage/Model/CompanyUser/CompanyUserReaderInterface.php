<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerShop\Yves\CompanyPage\Model\CompanyUser;

use Generated\Shared\Transfer\CompanyUserCollectionTransfer;
use Generated\Shared\Transfer\CustomerTransfer;

interface CompanyUserReaderInterface
{
    public function getFirstCompanyUserCollection(CustomerTransfer $customerTransfer): CompanyUserCollectionTransfer;

    public function isSearchOnServerRequired(CompanyUserCollectionTransfer $companyUserCollectionTransfer): bool;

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
    ): CompanyUserCollectionTransfer;

    /**
     * @param \Generated\Shared\Transfer\CompanyUserCollectionTransfer $companyUserCollectionTransfer
     * @param array<string, mixed> $formData
     *
     * @return \Generated\Shared\Transfer\CompanyUserCollectionTransfer
     */
    public function getSelectedCompanyUserCollection(
        CompanyUserCollectionTransfer $companyUserCollectionTransfer,
        array $formData
    ): CompanyUserCollectionTransfer;

    public function searchCompanyUsers(CustomerTransfer $customerTransfer, string $searchTerm): CompanyUserCollectionTransfer;
}
