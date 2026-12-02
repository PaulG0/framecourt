<?php

namespace Module_Business;

use Core\ConfigAjax;
use Core\ConfigUser;
use Core\ConfigDownload;
use Standard\Standard_statusCode;

class Business_Ajax extends ConfigAjax
{
    public function __construct()
    {
        $this->ListRequest = [
            'CustomerList' => [
                'argument' => [],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'CustomerProTypeList' => [
                'argument' => [],
                'Perm' => 0,
                'Receive' => 'GET'
            ],
            'CustomerSaveForm' => [
                'argument' => [
                    ['dataToSave', ['type' => 'String']]
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'CustomerEditForm' => [
                'argument' => [
                    ['dataToSave', ['type' => 'String']]
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'getDataCustomers_pro' => [
                'argument' => [
                    ['id_customer', ['type' => 'Int']]
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'syncWebCustomerPro' => [
                'argument' => [
                    ['id_customer', ['type' => 'Int']],
                    ['id_customer_pro', ['type' => 'Int']]
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'getAdresseListCustomerDetail_pro' => [
                'argument' => [
                    ['id_customer', ['type' => 'Int']]
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'AddMemberCustomerDetail_pro' => [
                'argument' => [
                    ['dataJson', ['type' => 'String']]
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'AddAddressCustomerDetail_pro' => [
                'argument' => [
                    ['dataJson', ['type' => 'String']]
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'AddProjectCustomer' => [
                'argument' => [
                    ['dataJson', ['type' => 'String']]
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'removeAddressSend' => [
                'argument' => [
                    ['id_customer', ['type' => 'Int']],
                    ['id_address', ['type' => 'Int']]
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'removeMemberSend' => [
                'argument' => [
                    ['id_customer', ['type' => 'Int']],
                    ['id_member', ['type' => 'Int']]
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'removeProjectSend' => [
                'argument' => [
                    ['id_project', ['type' => 'Int']]
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'updateProject' => [
                'argument' => [
                    ['id_project', ['type' => 'Int']],
                    ['name',       ['type' => 'String', 'default' => '']],
                    ['status',     ['type' => 'String', 'default' => '']],
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'getMemberListCustomerDetail_pro' => [
                'argument' => [
                    ['id_customer', ['type' => 'Int']]
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'searchMemberCustomer' => [
                'argument' => [
                    ['DataSearch', ['type' => 'String']],
                    ['id_customer', ['type' => 'Int']]
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'getProjectListCustomerDetail_pro' => [
                'argument' => [
                    ['id_customer', ['type' => 'Int']]
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'getListServiceProCustomers_pro' => [
                'argument' => [
                    ['id_customer', ['type' => 'Int']]
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'createProductAndLinkToProject' => [
                'argument' => [
                    ['productData', ['type' => 'String']]
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'createProductTierAndLinkToProject' => [
                'argument' => [
                    ['productData', ['type' => 'String']]
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'getProductListByProject' => [
                'argument' => [
                    ['id_project', ['type' => 'Int']]
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'removeProductProjectSend' => [
                'argument' => [
                    ['idProject', ['type' => 'Int']],
                    ['id_produit', ['type' => 'Int']]
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'getDataAddProductProject' => [
                'argument' => [],
                'Perm' => 1,
                'Receive' => 'GET'
            ],
            'getDataInfoProjectDetail' => [
                'argument' => [
                    ['idProject', ['type' => 'Int']]
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'getProjectFolderList' => [
                'argument' => [
                    ['id_project', ['type' => 'Int']],
                    ['id_parent_folder', ['type' => 'Int', 'default' => 0]],
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'createProjectFolder' => [
                'argument' => [
                    ['dataJson', ['type' => 'String']]
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'getProjectFilesByFolder' => [
                'argument' => [
                    ['id_project', ['type' => 'Int']],
                    ['id_folder', ['type' => 'Int']]
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'uploadProjectFiles' => [
                'argument' => [
                    ['id_project', ['type' => 'Int']],
                    ['id_folder', ['type' => 'Int']]
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'deleteProjectFile' => [
                'argument' => [
                    ['id_file', ['type' => 'Int']]
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'downloadProjectFile' => [
                'argument' => [
                    ['file_key', ['type' => 'String']]
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'deleteProjectFolder' => [
                'argument' => [
                    ['id_folder', ['type' => 'Int']]
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'getRelatedCompaniesByCustomer' => [
                'argument' => [
                    ['id_customer', ['type' => 'Int']],
                    ['siren',       ['type' => 'String', 'default' => '']],
                    ['firstname',   ['type' => 'String', 'default' => '']],
                    ['lastname',    ['type' => 'String', 'default' => '']],
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'getDataCustomers_private' => [
                'argument' => [
                    ['id_customer', ['type' => 'Int']]
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'getProjectSolutionList' => [
                'argument' => [
                    ['id_project', ['type' => 'Int']]
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'addProjectSolution' => [
                'argument' => [
                    ['dataJson', ['type' => 'String']]
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'deleteProjectSolution' => [
                'argument' => [
                    ['id_solution', ['type' => 'Int']]
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'deleteCustomer' => [
                'argument' => [
                    ['id_customer', ['type' => 'Int']]
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'searchCompanyWeb' => [
                'argument' => [
                    ['query', ['type' => 'String']]
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'importCompanyBySiren' => [
                'argument' => [
                    ['siren', ['type' => 'String']]
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'saveStakeholderShare' => [
                'argument' => [
                    ['id_customer_pro', ['type' => 'Int']],
                    ['entity_type', ['type' => 'String']],
                    ['id_contact', ['type' => 'Int']],
                    ['siren', ['type' => 'String']],
                    ['label', ['type' => 'String']],
                    ['percent', ['type' => 'String']]
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'getStakeholdersSummary' => [
                'argument' => [
                    ['id_customer', ['type' => 'Int']],
                    ['id_customer_pro', ['type' => 'Int']]
                ],
                'Perm' => 1,
                'Receive' => 'POST'
            ],
        ];
    }

    public function CustomerList(): Standard_statusCode
    {
        $result = Business_Controller::CustomerList();
        return new Standard_statusCode(200, $result);
    }

    public function CustomerProTypeList(): Standard_statusCode
    {
        $result = Business_Controller::CustomerProTypeList();
        return new Standard_statusCode(200, $result);
    }

    public function CustomerSaveForm($dataToSave): Standard_statusCode
    {
        $result = Business_Controller::CustomerSaveForm($dataToSave);
        return new Standard_statusCode(200, $result);
    }

    public function CustomerEditForm($dataToSave): Standard_statusCode
    {
        $result = Business_Controller::CustomerEditForm($dataToSave);
        return new Standard_statusCode(200, $result);
    }

    public function getDataCustomers_pro(int $id_customer): Standard_statusCode
    {
        $result = Business_Controller::getDataCustomers_pro($id_customer);
        return new Standard_statusCode(200, $result);
    }

    public function syncWebCustomerPro(int $id_customer, int $id_customer_pro): Standard_statusCode
    {
        $result = Business_Controller::syncWebCustomerPro($id_customer, $id_customer_pro);
        return new Standard_statusCode(200, $result);
    }

    public function getAdresseListCustomerDetail_pro(int $id_customer): Standard_statusCode
    {
        $result = Business_Controller::getAdresseListCustomerDetail_pro($id_customer);
        return new Standard_statusCode(200, $result);
    }

    public function AddAddressCustomerDetail_pro($dataJson): Standard_statusCode
    {
        $result = Business_Controller::AddAddressCustomerDetail_pro($dataJson);
        return new Standard_statusCode(200, [$result]);
    }

    public function AddProjectCustomer($dataJson): Standard_statusCode
    {
        $result = Business_Controller::AddProjectCustomer($dataJson);
        return new Standard_statusCode(200, [$result]);
    }

    public function removeAddressSend(int $id_customer, int $id_address): Standard_statusCode
    {
        Business_Controller::removeAddressSend($id_customer, $id_address);
        return new Standard_statusCode(200, ['success' => true]);
    }

    public function removeMemberSend(int $id_customer, int $id_member): Standard_statusCode
    {
        Business_Controller::removeMemberSend($id_customer, $id_member);
        return new Standard_statusCode(200, ['success' => true]);
    }

    public function removeProjectSend(int $id_project): Standard_statusCode
    {
        $result = Business_Controller::removeProjectSend($id_project);
        return new Standard_statusCode(200, ['success' => (bool)$result]);
    }

    public function updateProject(int $id_project, ?string $name = null, ?string $status = null): Standard_statusCode
    {
        $result = Business_Controller::updateProject($id_project, $name, $status);
        return new Standard_statusCode(200, $result);
    }

    public function getMemberListCustomerDetail_pro(int $id_customer): Standard_statusCode
    {
        $result = Business_Controller::getMemberListCustomerDetail_pro($id_customer);
        return new Standard_statusCode(200, $result);
    }

    public function AddMemberCustomerDetail_pro($dataJson): Standard_statusCode
    {
        $result = Business_Controller::AddMemberCustomerDetail_pro($dataJson);
        return new Standard_statusCode(200, $result);
    }

    public function searchMemberCustomer(string $DataSearch, int $id_customer): Standard_statusCode
    {
        $result = Business_Controller::searchMemberCustomer($DataSearch, $id_customer);
        return new Standard_statusCode(200, $result);
    }

    public function getProjectListCustomerDetail_pro(int $id_customer): Standard_statusCode
    {
        $result = Business_Controller::getProjectListCustomerDetail_pro($id_customer);
        return new Standard_statusCode(200, $result);
    }

    public function getListServiceProCustomers_pro(int $id_customer): Standard_statusCode
    {
        $result = Business_Controller::getListServiceProCustomers_pro($id_customer);
        return new Standard_statusCode(200, $result);
    }

    public function createProductAndLinkToProject($productData): Standard_statusCode
    {
        $result = Business_Controller::createProductAndLinkToProject($productData);
        return new Standard_statusCode(200, $result);
    }

    public function createProductTierAndLinkToProject($productData): Standard_statusCode
    {
        $result = Business_Controller::createProductTierOnlyAndLinkToProject($productData);
        return new Standard_statusCode(200, $result);
    }

    public function getProductListByProject(int $id_project): Standard_statusCode
    {
        $result = Business_Controller::getProductListByProject($id_project);
        return new Standard_statusCode(200, $result);
    }

    public function removeProductProjectSend(int $idProject, int $id_produit): Standard_statusCode
    {
        $result = Business_Controller::removeProductProjectSend($idProject, $id_produit);
        return new Standard_statusCode(200, $result);
    }

    public function getDataAddProductProject(): Standard_statusCode
    {
        $result = Business_Controller::getDataAddProductProject();
        return new Standard_statusCode(200, $result);
    }

    public function getDataInfoProjectDetail(int $idProject): Standard_statusCode
    {
        $result = Business_Controller::getDataInfoProjectDetail($idProject);
        return new Standard_statusCode(200, $result);
    }

    public function getProjectFolderList(int $id_project, $id_parent_folder = 0): Standard_statusCode
    {
        $result = Business_Controller::getProjectFolderList($id_project, (int)$id_parent_folder);
        return new Standard_statusCode(200, $result);
    }

    public function createProjectFolder(string $dataJson): Standard_statusCode
    {
        $result = Business_Controller::createProjectFolder($dataJson);
        return new Standard_statusCode(200, $result);
    }

    public function getProjectFilesByFolder(int $id_project, int $id_folder): Standard_statusCode
    {
        $result = Business_Controller::getProjectFilesByFolder($id_project, $id_folder);
        return new Standard_statusCode(200, $result);
    }

    public function uploadProjectFiles(int $id_project, int $id_folder): Standard_statusCode
    {
        $result = Business_Controller::uploadProjectFiles($id_project, $id_folder, $_FILES['files'] ?? []);
        return new Standard_statusCode(200, $result);
    }

    public function deleteProjectFile(int $id_file): Standard_statusCode
    {
        $result = Business_Controller::deleteProjectFile($id_file);
        return new Standard_statusCode(200, $result);
    }

    public function downloadProjectFile(string $file_key): Standard_statusCode
    {
        if (!ConfigUser::validateSessionAndCookie()) {
            return new Standard_statusCode(403, ['error' => 'Accès refusé']);
        }

        $secureUrl = ConfigDownload::generateSecureDownloadLink($file_key, 'Business');

        if (!$secureUrl) {
            return new Standard_statusCode(404, ['error' => 'Fichier introuvable']);
        }

        return new Standard_statusCode(200, ['secure_url' => $secureUrl]);
    }

    public function deleteProjectFolder(int $id_folder): Standard_statusCode
    {
        $result = Business_Controller::deleteProjectFolderRecursive($id_folder);

        if ($result) {
            return new Standard_statusCode(200, ['success' => true]);
        }

        return new Standard_statusCode(500, ['success' => false, 'error' => 'Impossible de supprimer le dossier']);
    }

    public function getRelatedCompaniesByCustomer(
        int $id_customer,
        ?string $siren = null,
        ?string $firstname = null,
        ?string $lastname = null
    ): Standard_statusCode {
        $result = Business_Controller::getRelatedCompaniesByCustomer($id_customer, $siren, $firstname, $lastname);
        return new Standard_statusCode(200, $result);
    }

    public function getDataCustomers_private(int $id_customer): Standard_statusCode
    {
        $data = Business_Controller::getDataCustomers_private($id_customer);
        return new Standard_statusCode(200, $data ?: []);
    }

    public function getProjectSolutionList(int $id_project): Standard_statusCode
    {
        $result = Business_Controller::getProjectSolutionList($id_project);
        return new Standard_statusCode(200, $result);
    }

    public function addProjectSolution(string $dataJson): Standard_statusCode
    {
        $result = Business_Controller::addProjectSolution($dataJson);
        return new Standard_statusCode(200, $result);
    }

    public function deleteProjectSolution(int $id_solution): Standard_statusCode
    {
        $result = Business_Controller::deleteProjectSolution($id_solution);
        return new Standard_statusCode(200, $result);
    }

    public function deleteCustomer(int $id_customer): Standard_statusCode
    {
        $result = Business_Controller::deleteCustomer($id_customer);
        return new Standard_statusCode(200, $result);
    }

    public function searchCompanyWeb(string $query): Standard_statusCode
    {
        $result = Business_Controller::searchCompanyWeb($query);
        return new Standard_statusCode(200, $result);
    }

    public function importCompanyBySiren(string $siren): Standard_statusCode
    {
        $result = Business_Controller::importCompanyBySiren($siren);
        return new Standard_statusCode(200, $result);
    }

    public function saveStakeholderShare(
        int $id_customer_pro,
        string $entity_type,
        int $id_contact,
        string $siren,
        string $label,
        string $percent
    ): Standard_statusCode {
        $result = Business_Controller::saveStakeholderShare(
            $id_customer_pro,
            $entity_type,
            $id_contact,
            $siren,
            $label,
            (float)str_replace(',', '.', $percent)
        );
        return new Standard_statusCode(200, $result);
    }

    public function getStakeholdersSummary(int $id_customer, int $id_customer_pro): Standard_statusCode
    {
        $result = Business_Controller::getStakeholdersSummary($id_customer, $id_customer_pro);
        return new Standard_statusCode(200, $result);
    }
}