<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerShopTest\Yves\CompanyPage\Form;

use Spryker\Service\UtilSanitizeXss\UtilSanitizeXssService;
use SprykerShop\Yves\CompanyPage\CompanyPageFactory;
use SprykerShop\Yves\CompanyPage\Form\CompanyBusinessUnitForm;
use SprykerShop\Yves\ShopUi\Dependency\Service\ShopUiToUtilSanitizeXssServiceBridge;
use SprykerShop\Yves\ShopUi\Form\Type\Extension\SanitizeXssTypeExtension;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\PreloadedExtension;
use Symfony\Component\Form\Test\TypeTestCase;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Validation;

/**
 * Auto-generated group annotations
 *
 * @group SprykerShopTest
 * @group Yves
 * @group CompanyPage
 * @group Form
 * @group CompanyBusinessUnitFormTest
 * Add your own group annotations below this line
 */
class CompanyBusinessUnitFormTest extends TypeTestCase
{
    protected const string BUSINESS_UNIT_NAME_WITH_MARKUP = '<img src=x onerror=alert(1)>XSS-CHECK';

    protected const string BUSINESS_UNIT_NAME_WITHOUT_MARKUP = 'Pump & Co "North" #2';

    public function testGivenNameWithScriptableMarkupWhenFormIsSubmittedThenNameIsSanitized(): void
    {
        // Arrange
        $companyBusinessUnitForm = $this->createCompanyBusinessUnitForm();

        // Act
        $companyBusinessUnitForm->submit([CompanyBusinessUnitForm::FIELD_NAME => static::BUSINESS_UNIT_NAME_WITH_MARKUP]);

        // Assert
        $name = (string)$companyBusinessUnitForm->get(CompanyBusinessUnitForm::FIELD_NAME)->getData();
        $this->assertStringNotContainsString('onerror', $name);
        $this->assertStringContainsString('XSS-CHECK', $name);
    }

    public function testGivenNameWithoutMarkupWhenFormIsSubmittedThenNameIsUnchanged(): void
    {
        // Arrange
        $companyBusinessUnitForm = $this->createCompanyBusinessUnitForm();

        // Act
        $companyBusinessUnitForm->submit([CompanyBusinessUnitForm::FIELD_NAME => static::BUSINESS_UNIT_NAME_WITHOUT_MARKUP]);

        // Assert
        $this->assertSame(static::BUSINESS_UNIT_NAME_WITHOUT_MARKUP, $companyBusinessUnitForm->get(CompanyBusinessUnitForm::FIELD_NAME)->getData());
    }

    /**
     * @return list<\Symfony\Component\Form\FormExtensionInterface>
     */
    protected function getExtensions(): array
    {
        $companyBusinessUnitForm = new CompanyBusinessUnitForm();
        $companyBusinessUnitForm->setFactory($this->createCompanyPageFactoryMock());

        return [
            new ValidatorExtension(Validation::createValidator()),
            new PreloadedExtension([$companyBusinessUnitForm], []),
        ];
    }

    /**
     * @return list<\Symfony\Component\Form\FormTypeExtensionInterface>
     */
    protected function getTypeExtensions(): array
    {
        return [
            new SanitizeXssTypeExtension(new ShopUiToUtilSanitizeXssServiceBridge(new UtilSanitizeXssService())),
        ];
    }

    protected function createCompanyPageFactoryMock(): CompanyPageFactory
    {
        $companyPageFactoryMock = $this->createMock(CompanyPageFactory::class);
        $companyPageFactoryMock->method('createCompanyUserRelationConstraint')->willReturn(new Callback(static function (): void {
        }));

        return $companyPageFactoryMock;
    }

    protected function createCompanyBusinessUnitForm(): FormInterface
    {
        return $this->factory->create(CompanyBusinessUnitForm::class, null, [
            CompanyBusinessUnitForm::FIELD_COMPANY_UNIT_ADDRESSES => [],
            CompanyBusinessUnitForm::FIELD_FK_PARENT_COMPANY_BUSINESS_UNIT => [],
        ]);
    }
}
