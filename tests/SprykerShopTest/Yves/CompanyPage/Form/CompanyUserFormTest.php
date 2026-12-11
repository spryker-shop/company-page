<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerShopTest\Yves\CompanyPage\Form;

use SprykerShop\Yves\CompanyPage\CompanyPageFactory;
use SprykerShop\Yves\CompanyPage\Form\CompanyUserForm;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\PreloadedExtension;
use Symfony\Component\Form\Test\TypeTestCase;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Validation;

/**
 * @group SprykerShopTest
 * @group Yves
 * @group CompanyPage
 * @group Form
 * @group CompanyUserFormTest
 */
class CompanyUserFormTest extends TypeTestCase
{
    protected const int ID_COMPANY_ROLE_OWN = 11;

    protected const int ID_COMPANY_ROLE_FOREIGN = 12;

    protected const int ID_COMPANY_BUSINESS_UNIT_OWN = 21;

    protected const int ID_COMPANY_BUSINESS_UNIT_FOREIGN = 22;

    public function testAcceptsCompanyRoleAndBusinessUnitOfTheCurrentCompany(): void
    {
        // Arrange
        $companyUserForm = $this->createCompanyUserForm();

        // Act
        $companyUserForm->submit($this->createSubmittedData(static::ID_COMPANY_ROLE_OWN, static::ID_COMPANY_BUSINESS_UNIT_OWN));

        // Assert
        $this->assertTrue($companyUserForm->get(CompanyUserForm::FIELD_COMPANY_ROLE_COLLECTION)->isValid());
        $this->assertTrue($companyUserForm->get(CompanyUserForm::FIELD_FK_COMPANY_BUSINESS_UNIT)->isValid());
    }

    /**
     * @dataProvider provideForeignChoices
     */
    public function testRejectsCompanyRoleOrBusinessUnitThatIsNotOfferedForTheCurrentCompany(
        string $fieldName,
        int $idCompanyRole,
        int $idCompanyBusinessUnit
    ): void {
        // Arrange
        $companyUserForm = $this->createCompanyUserForm();

        // Act
        $companyUserForm->submit($this->createSubmittedData($idCompanyRole, $idCompanyBusinessUnit));

        // Assert
        $this->assertFalse($companyUserForm->isValid());
        $this->assertFalse($companyUserForm->get($fieldName)->isValid());
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function provideForeignChoices(): array
    {
        return [
            'company role of another company' => [CompanyUserForm::FIELD_COMPANY_ROLE_COLLECTION, static::ID_COMPANY_ROLE_FOREIGN, static::ID_COMPANY_BUSINESS_UNIT_OWN],
            'business unit of another company' => [CompanyUserForm::FIELD_FK_COMPANY_BUSINESS_UNIT, static::ID_COMPANY_ROLE_OWN, static::ID_COMPANY_BUSINESS_UNIT_FOREIGN],
        ];
    }

    /**
     * @return list<\Symfony\Component\Form\FormExtensionInterface>
     */
    protected function getExtensions(): array
    {
        $companyUserForm = new CompanyUserForm();
        $companyUserForm->setFactory($this->createCompanyPageFactoryMock());

        return [
            new ValidatorExtension(Validation::createValidator()),
            new PreloadedExtension([$companyUserForm], []),
        ];
    }

    protected function createCompanyPageFactoryMock(): CompanyPageFactory
    {
        $companyPageFactoryMock = $this->createMock(CompanyPageFactory::class);
        $companyPageFactoryMock->method('createCompanyUserRelationConstraint')->willReturn(new Callback(static function (): void {
        }));
        $companyPageFactoryMock->method('createCompanyUserCustomerRelationConstraint')->willReturn(new Callback(static function (): void {
        }));

        return $companyPageFactoryMock;
    }

    protected function createCompanyUserForm(): FormInterface
    {
        return $this->factory->create(CompanyUserForm::class, null, [
            CompanyUserForm::OPTION_COMPANY_ROLE_CHOICES => ['Admin' => static::ID_COMPANY_ROLE_OWN],
            CompanyUserForm::OPTION_BUSINESS_UNIT_CHOICES => [static::ID_COMPANY_BUSINESS_UNIT_OWN => 'Headquarters'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function createSubmittedData(int $idCompanyRole, int $idCompanyBusinessUnit): array
    {
        return [
            CompanyUserForm::FIELD_COMPANY_ROLE_COLLECTION => [(string)$idCompanyRole],
            CompanyUserForm::FIELD_FK_COMPANY_BUSINESS_UNIT => (string)$idCompanyBusinessUnit,
            CompanyUserForm::FIELD_SALUTATION => 'Mr',
            CompanyUserForm::FIELD_FIRST_NAME => 'Sonia',
            CompanyUserForm::FIELD_LAST_NAME => 'Wagner',
            CompanyUserForm::FIELD_EMAIL => 'sonia@example.com',
        ];
    }
}
