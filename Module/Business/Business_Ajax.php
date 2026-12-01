<?php

namespace Module_Business;

use Core\ConfigAjax;
use Core\ConfigUser;
use Core\ConfigDownload;
use Standard\Standard_time;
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
                ], // Aucun argument requis
                'Perm' => 1,
                'Receive' => 'POST'
            ],
            'removeMemberSend' => [
                'argument' => [
                    ['id_customer', ['type' => 'Int']],
                    ['id_member', ['type' => 'Int']]
                ], // Aucun argument requis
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
                    ['id_parent_folder', ['type' => 'Int']],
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
        Business_Controller::CustomerEditForm($dataToSave);
        return new Standard_statusCode(200);
    }

    public function getDataCustomers_pro(Int $id_customer): Standard_statusCode
    {
        $result = Business_Controller::getDataCustomers_pro($id_customer);
        return new Standard_statusCode(200, $result);
    }

    public function syncWebCustomerPro(Int $id_customer, Int $id_customer_pro): Standard_statusCode
    {
        $result = Business_Controller::syncWebCustomerPro($id_customer, $id_customer_pro);
        return new Standard_statusCode(200, $result);
    }
    public function getAdresseListCustomerDetail_pro(Int $id_customer): Standard_statusCode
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

    public function removeAddressSend(Int $id_customer, Int $id_address): Standard_statuscode
    {
        Business_Controller::removeAddressSend($id_customer, $id_address);
        return new Standard_statusCode(200);
    }
    public function removeMemberSend(Int $id_customer, Int $id_member): Standard_statusCode
    {
        Business_Controller::removeMemberSend($id_customer, $id_member);
        return new Standard_statusCode(200);
    }
    public function removeProjectSend(Int $id_project): Standard_statusCode
    {
        $result = Business_Controller::removeProjectSend($id_project);
        return new Standard_statusCode(200, ['success' => (bool)$result]);
    }

    public function updateProject(Int $id_project, ?String $name = null, ?String $status = null): Standard_statusCode
    {
        $result = Business_Controller::updateProject($id_project, $name, $status);
        return new Standard_statusCode(200, $result);
    }


    public function getMemberListCustomerDetail_pro(Int $id_customer): Standard_statusCode
    {
        $result = Business_Controller::getMemberListCustomerDetail_pro($id_customer);
        return new Standard_statusCode(200, $result);
    }
    public function AddMemberCustomerDetail_pro($dataJson): Standard_statusCode
    {
        $result = Business_Controller::AddMemberCustomerDetail_pro($dataJson);
        return new Standard_statusCode(200, [$result]);
    }

    public function searchMemberCustomer(String $DataSearch, Int $id_customer): Standard_statusCode
    {
        $result = Business_Controller::searchMemberCustomer($DataSearch, $id_customer);
        return new Standard_statusCode(200, $result);
    }


    public function getProjectListCustomerDetail_pro(Int $id_customer): Standard_statusCode
    {
        $result = Business_Controller::getProjectListCustomerDetail_pro($id_customer);
        return new Standard_statusCode(200, $result);
    }
    public function getListServiceProCustomers_pro(Int $id_customer): Standard_statusCode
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

    public function getProductListByProject(Int $id_project): Standard_statusCode
    {
        $result = Business_Controller::getProductListByProject($id_project);
        return new Standard_statusCode(200, $result);
    }

    public function removeProductProjectSend(Int $idProject, Int $id_produit): Standard_statusCode
    {
        $result = Business_Controller::removeProductProjectSend($idProject, $id_produit);
        return new Standard_statusCode(200, $result);
    }
    public function getDataAddProductProject()
    {
        $result = Business_Controller::getDataAddProductProject();
        return new Standard_statusCode(200, $result);
    }
    public function getDataInfoProjectDetail(Int $idProject): Standard_statusCode
    {
        $result = Business_Controller::getDataInfoProjectDetail($idProject);
        return new Standard_statusCode(200, $result);
    }

    public function getProjectFolderList(Int $id_project, $id_parent_folder = null): Standard_statusCode
    {
        $result = Business_Controller::getProjectFolderList($id_project, $id_parent_folder);
        return new Standard_statusCode(200, $result);
    }

    public function createProjectFolder(String $dataJson): Standard_statusCode
    {
        $result = Business_Controller::createProjectFolder($dataJson);
        return new Standard_statusCode(200, $result);
    }
    public function getProjectFilesByFolder(Int $id_project, Int $id_folder): Standard_statusCode
    {
        $result = Business_Controller::getProjectFilesByFolder($id_project, $id_folder);
        return new Standard_statusCode(200, $result);
    }

    public function uploadProjectFiles(Int $id_project, Int $id_folder): Standard_statusCode
    {
        $result = Business_Controller::uploadProjectFiles($id_project, $id_folder, $_FILES['files'] ?? []);
        return new Standard_statusCode(200, $result);
    }


    public function deleteProjectFile(Int $id_file): Standard_statusCode
    {
        $result = Business_Controller::deleteProjectFile($id_file);
        return new Standard_statusCode(200, $result);
    }

    /**
     * (Optionnel) Téléchargement direct d’un fichier Business depuis AJAX.
     * À utiliser uniquement pour test ou cas particuliers.
     *
     * @param string $file_key
     * @return void
     */
    public function downloadProjectFile(string $file_key): Standard_statusCode
    {
        // Vérifie la session
        if (!ConfigUser::validateSessionAndCookie()) {
            return new Standard_statusCode(403, ['error' => 'Accès refusé']);
        }

        // Génère une URL sécurisée avec le module "Business"
        $secureUrl = ConfigDownload::generateSecureDownloadLink($file_key, 'Business');

        if (!$secureUrl) {
            return new Standard_statusCode(404, ['error' => 'Fichier introuvable']);
        }

        // Retourne l’URL au format JSON
        return new Standard_statusCode(200, ['secure_url' => $secureUrl]);
    }


    public function deleteProjectFolder(Int $id_folder): Standard_statusCode
    {
        // Appelle la méthode du controller pour supprimer le dossier et tout son contenu
        $result = Business_Controller::deleteProjectFolderRecursive($id_folder);

        if ($result) {
            return new Standard_statusCode(200, ['success' => true]);
        } else {
            return new Standard_statusCode(500, ['success' => false, 'error' => 'Impossible de supprimer le dossier']);
        }
    }

    public function getRelatedCompaniesByCustomer(
        Int $id_customer,
        ?String $siren = null,
        ?String $firstname = null,
        ?String $lastname = null
    ): Standard_statusCode {
        $result = Business_Controller::getRelatedCompaniesByCustomer($id_customer, $siren, $firstname, $lastname);
        return new Standard_statusCode(200, $result);
    }

    public function getDataCustomers_private(Int $id_customer): Standard_statusCode
    {
        $result = Business_Controller::getDataCustomers_private($id_customer);
        return new Standard_statusCode(200, $result);
    }

    public function getProjectSolutionList(Int $id_project): Standard_statusCode
    {
        $result = Business_Controller::getProjectSolutionList($id_project);
        return new Standard_statusCode(200, $result);
    }

    public function addProjectSolution(String $dataJson): Standard_statusCode
    {
        $result = Business_Controller::addProjectSolution($dataJson);
        return new Standard_statusCode(200, $result);
    }

    public function deleteProjectSolution(Int $id_solution): Standard_statusCode
    {
        $result = Business_Controller::deleteProjectSolution($id_solution);
        return new Standard_statusCode(200, $result);
    }
    public function deleteCustomer(Int $id_customer): Standard_statusCode
    {
        $result = Business_Controller::deleteCustomer($id_customer);
        return new Standard_statusCode(200, $result);
    }

    public function searchCompanyWeb(String $query): Standard_statusCode
    {
        $result = Business_Controller::searchCompanyWeb($query);
        return new Standard_statusCode(200, $result);
    }

    public function importCompanyBySiren(String $siren): Standard_statusCode
    {
        $result = Business_Controller::importCompanyBySiren($siren);
        return new Standard_statusCode(200, $result);
    }

    public function saveStakeholderShare(
        Int $id_customer_pro,
        String $entity_type,
        Int $id_contact,
        String $siren,
        String $label,
        String $percent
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

    public function getStakeholdersSummary(Int $id_customer, Int $id_customer_pro): Standard_statusCode
    {
        $result = Business_Controller::getStakeholdersSummary($id_customer, $id_customer_pro);
        return new Standard_statusCode(200, $result);
    }
}
