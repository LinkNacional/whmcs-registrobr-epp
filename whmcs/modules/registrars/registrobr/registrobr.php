<?php

# Copyright (c) 2013-2023, NIC.br (R)
#
# This program is free software: you can redistribute it and/or modify
# it under the terms of the GNU General Public License as published by
# the Free Software Foundation, either version 3 of the License, or
# (at your option) any later version.
#

# This program is distributed in the hope that it will be useful,
# but WITHOUT ANY WARRANTY; without even the implied warranty of
# MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
# GNU General Public License for more details.

#
# You should have received a copy of the GNU General Public License
# along with this program.  If not, see <http://www.gnu.org/licenses/>.



# Official Website for whmcs-registrobr-epp
# https://github.com/registrobr/whmcs-registrobr-epp


# More information on NIC.br(R) domain registration services, Registro.br(TM), can be found at http://registro.br
# Information for service providers available at http://registro.br/provedor/epp

# NIC.br(R) is a not-for-profit organization dedicated to domain registrations and fostering of the Internet in Brazil. No WHMCS services of any kind are available from NIC.br(R).


use WHMCS\Domains\DomainLookup\ResultsList;
use WHMCS\Domains\DomainLookup\SearchResult;
use WHMCS\Database\Capsule;


# Configuration array

$include_path = ROOTDIR . '/modules/registrars/registrobr';
set_include_path($include_path . PATH_SEPARATOR . get_include_path());

function registrobr_MetaData() {
    return array(
        'DisplayName' => 'Registro.br',
        'APIVersion' => '1.1',
        'NonLinearRegistrationPricing' => false,
    );
}


function registrobr_getConfigArray() {

    $results = localAPI('GetSupportDepartments', array());
    if (($results['result']=='success')&&($results['totalresults'] > 0)) {
        $numdepts = $results['totalresults'];
        foreach ($results['departments']['department'] as &$dept) {
            $deptoptions = $deptoptions . $dept['id'] . "," ;
            $deptnames = $deptnames . $dept['id'] . '-' . $dept['name'] . ",";
            
        }
        $deptoptions = rtrim($deptoptions,",");
        $deptnames = rtrim($deptnames,",");
        
    } else {
       $deptoptions = "1";
       $deptnames = "1 - Undefined";
    }
    
    $configarray = array(
        "BetaUsername" => array( "Type" => "text", "Size" => "16", "Description" => "Numerical Provider ID for Beta (OT&E)" ),
        "BetaPassword" => array( "Type" => "password", "Size" => "20", "Description" => "EPP Password for Beta (OT&E)" ),
        "ProdUsername" => array( "Type" => "text", "Size" => "16", "Description" => "Numerical Provider ID for Production" ),
        "ProdPassword" => array( "Type" => "password", "Size" => "20", "Description" => "EPP Password for Production" ),
        "ProdCertificate" => array( "Type" => "text", "Description" => "Path of production certificate .pem" ),
        "ProdPassphrase" => array( "Type" => "password", "Size" => "20", "Description" => "Passphrase to the production certificate file" ),
        "TestMode" => array( "Type" => "radio" , "Options" => "Beta,Prod", "Description" => "If Beta connects to beta.registro.br instead of production server", "Default" => "Beta"),
        "firstyearprice" => array ("Type" => "text", "Size" >= "16", "Description" => "1st year price for .br domain registrations", "Default" => "40.00"),
        "renewalprice" => array ("Type" => "text", "Size" >= "16", "Description" => "Renewal and additional years price .br for domain registrations", "Default" => "40.00"),
        "ReprovisionTLDs" => array ("Type" => "radio", "Options" => "Unconfigured,No,Yes", "Description" => "Force reprovision of .br TLDs (required to update pricing)", "Default" => "Unconfigured"),
        "TechC" => array( "FriendlyName" => "Tech Contact", "Type" => "text", "Size" => "20", "Description" => "Tech Contact used in new registrations; blank will make registrant the Tech contact" ),
        "TechDept" => array( "FriendlyName" => "Tech Department ID", "Type" => "dropdown", "Options" => $deptoptions, "Description" => $deptnames, "Default" => "1"),
        "FinanceDept" => array( "FriendlyName" => "Finance Department ID", "Type" => "dropdown", "Options" => $deptoptions, "Description" => $deptnames, "Default" => "1"),
        "PollTicketsEnabled" => array( "FriendlyName" => "Enable Poll Ticket Creation", "Type" => "radio", "Options" => "Yes,No", "Description" => "Create support tickets from Registro.br EPP poll messages", "Default" => "Yes"),
        "PollTicketsEmailEnabled" => array( "FriendlyName" => "Enable Poll Ticket Emails", "Type" => "radio", "Options" => "Yes,No", "Description" => "Send WHMCS ticket emails for poll-generated tickets", "Default" => "Yes"),
        "Language" => array ( "Type" => "radio", "Options" => "English,Portuguese", "Description" => "Escolha Portuguese para mensagens em Portugu&ecircs", "Default" => "English"),
                         #"UnityTesting" => array ( "Type" => "radio", "Options" => "Normal,Case1,Case2,Case3","Description" => "Use only for code quality testing", "Default" => "Normal"),
                         #"UT-Domain" => array( "Type" => "text", "Description" => "Domain name for unity testing"),
                         #"UT-NameServer1" => array( "Type" => "text", "Description" => "Domain name server #1 for unity testing"),
                         #"UT-NameServer2" => array( "Type" => "text", "Description" => "Domain name server #2 for unity testing"),
		"HideAutoDNS" => array( "FriendlyName" => "Hide Registro.br Auto DNS", "Type" => "radio", "Options" => "No,Yes", "Description" => "Hide Registro.br default nameservers (*.auto.dns.br) from the nameserver fields in the client panel. Select 'No' to display them to clients.", "Default" => "No"),
        'MonitorBalance' => [
            'FriendlyName' => 'Monitorar Saldo (Dashboard)',
            'Type' => 'yesno',
            'Description' => 'Ativa os alertas de saldo via Poll e falhas de registro no Widget do painel',
            'Default' => '',
        ],
        'BalanceWarningLimit' => [
            'FriendlyName' => 'Limite de aviso de crédito (R$)',
            'Type' => 'text',
            'Size' => '10',
            'Description' => 'Usar o mesmo valor configurado em "Limite máximo para aviso de crédito" no painel do Registro.br. Usado para calcular SALDO BAIXO a partir do creditBalance recebido no poll.',
            'Default' => '300',
        ],
        'PixCopiaCola' => [
            'FriendlyName' => 'Código Pix Copia e Cola',
            'Type' => 'textarea',
            'Rows' => '3',
            'Description' => 'Cole aqui o código Pix do Registro.br. Ele será exibido no Dashboard quando o saldo estiver baixo.',
            'Default' => '',
        ],
        'PixQRCodeExternal' => [
            'FriendlyName' => 'Gerar Imagem do QR Code (API Externa)',
            'Type' => 'yesno',
            'Description' => 'Marque para desenhar o QR Code na tela usando uma API externa. Se desmarcado (mais seguro), exibe apenas o botão "Copiar".',
            'Default' => '',
        ],
        "FriendlyName" => array("Type" => "System", "Value"=>"Registro.br"),
        "Description" => array("Type" => "System", "Value"=>"https://registro.br/tecnologia/provedor-hospedagem.html?secao=epp"),


        );

    #$moduleparams = getregistrarconfigoptions('registrobr');

    #print_r($moduleparams);exit;
    
    # Remove # from the comments bellow to perform unity testing
    #if(($moduleparams['TestMode'] == 'on' )and ($moduleparams['UnityTesting'] != 'Normal')){

        //case1 => register a domain
        //case2 => check nameservers,contacts and delete the domain
        //case3 => check nameservers,contacts and renew the domain

        //Check few minutes later if the domain was correct registered (whois -hbeta.registro.br domain)
        //If the domain is ok, change testtype to 0 and load the url below again

        #require_once('RegistroEPP/RegistroEPPFactory.class.php');

        #$objRegistroEPPTest = RegistroEPPFactory::build('RegistroEPPTest');

        #//Register a new domain, with DNS OK
        #$objRegistroEPPTest->testCase($moduleparams);

    #}


    return $configarray;

}

// Availability check
// Fall-back to WHOIS is provided
// Even so, for multi-TLD installations whois.json is preferred

function registrobr_CheckAvailability($params)
{
    // registrar configuration values

    
    require_once('TLDs.php');
    
    $target = ($params['TestMode'] == 'Beta') ?  'https://rdap.beta.registro.br/domain/' : 'https://rdap.registro.br/domain/' ;

    // availability check parameters
    $searchTerm = $params['searchTerm'];
    $tldsToInclude = $params['tldsToInclude'];
    
   
    if (empty($searchTerm)) {
        $searchTerm = $params['sld'];
    }
    
  
    $results = new ResultsList();

    
    foreach ($tldsToInclude as $tld) {
        $searchResult = new SearchResult($searchTerm, $tld);
        
        if (in_array($tld, $registrobr_AllTLDs)) {
            
            
            try {
                
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $target . $searchTerm . $tld);
                curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'GET');
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 1);
                curl_setopt($ch, CURLOPT_HEADER, false);
                curl_setopt($ch, CURLOPT_NOBODY, false);
                curl_setopt($ch, CURLOPT_TIMEOUT, 5);
                $response = curl_exec($ch);
                
                if (curl_errno($ch)) {
                    throw new \Exception('Connection Error: ' . curl_errno($ch) . ' - ' . curl_error($ch));
                }
                
                $httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                
                curl_close($ch);
                
               
                                                               
                switch ($httpcode) {
                    case 404:
                        $searchResult->setStatus(SearchResult::STATUS_NOT_REGISTERED);
                        break;
                    case 200:
                        $result = strstr($response,"nameservers");
                        if ($result !== false) {
                            $searchResult->setStatus(SearchResult::STATUS_REGISTERED);
                        } else {
                            $searchResult->setStatus(SearchResult::STATUS_RESERVED);
                        }
                        break;
                    default:
                        $searchResult->setStatus(SearchResult::STATUS_UNKNOWN);
                        break;
                        
                }
                
               
                    
               
                
                
            } catch (\Exception $e) {
                return array(
                             'error' => $e->getMessage(),
                             );
            }
        } else {
            
                $postData = array(
                'domain' => $searchTerm . $tld,
            );
           
            $whois = localAPI('DomainWhois', $postData);
            if ($whois['result']!=='success') {
                $searchResult->setStatus(SearchResult::STATUS_UNKNOWN);
                } elseif ($whois['status']=='unavailable') {
                    $searchResult->setStatus(SearchResult::STATUS_REGISTERED);
                } else {
                    $searchResult->setStatus(SearchResult::STATUS_NOT_REGISTERED);
                }
        }
        
        $results->append($searchResult);
        
        
    }
    
   
    return $results;
    
}

# Function to return current nameservers

function registrobr_GetNameservers($params) {

    /*
     $params example:

      Array
    (
    [domainid] => 54
    [sld] => toccos17
    [tld] => com.br
    [regperiod] => 1
    [registrar] => registrobr
    [regtype] => Register
    [Certificate] =>
    [CNPJ] => 1
    [CPF] => 1
    [FinanceDept] => 1
    [Language] => English
    [Passphrase] =>
    [Password] =>
    [TechC] =>
    [TechDept] => 1
    [TestMode] => on
    [Username] => 237
    )

     *
     */

    require_once('RegistroEPP/RegistroEPPFactory.class.php');


    $domain = $params["sld"].".".$params["tld"];


    # Grab module parameters
    $moduleparams = _registrobr_Selector();
    $objRegistroEPP = RegistroEPPFactory::build('RegistroEPPDomain');
    $objRegistroEPP->set('domain',$domain);
    $objRegistroEPP->set('language',$moduleparams['Language']);

    try {
        $objRegistroEPP->login($moduleparams);
    }
    catch (Exception $e){
        $values["error"] = $e->getMessage();
        return $values;
    }


    try {
            //Request domain info

            $objRegistroEPP->getInfo();

    } catch (Exception $e){
                $values["error"] = $e->getMessage();
                return $values;
            }
        

    $nameservers = $objRegistroEPP->get('nameservers');

    foreach ($nameservers as $key => $value) {
        $value = trim($value);
        $value = rtrim($value, '.');

        if ($params['HideAutoDNS'] === 'Yes' && str_ends_with(strtolower($value), ".auto.dns.br")) {
            $nameservers[$key] = "";
            continue;
        }
        $nameservers[$key] = $value;
    }
    
    return $nameservers;

    /*
     Expected Output
     Array
    (
    [ns1] => dns1.stabletransit.com
    [ns2] => dns2.stabletransit.com
    )

     */

}

# Function to save set of nameservers

function registrobr_SaveNameservers($params) {

    /*
     Array
     (
     [domainid] => 54
     [sld] => toccos17
     [tld] => com.br
     [regperiod] => 1
     [registrar] => registrobr
     [regtype] => Register
     [ns1] => dns2.stabletransit.com
     [ns2] => dns1.stabletransit.com
     [ns3] =>
     [ns4] =>
     [ns5] =>
     [Certificate] =>
     [CNPJ] => 1
     [CPF] => 1
     [FinanceDept] => 1
     [Language] => English
     [Passphrase] =>
     [Password] =>
     [TechC] =>
     [TechDept] => 1
     [TestMode] => on
     [Username] => 237
     )

     */

    require_once('RegistroEPP/RegistroEPPFactory.class.php');



    $domain = $params["sld"].".".$params["tld"];


    # Grab module parameters
    $moduleparams = _registrobr_Selector();

    $objRegistroEPP = RegistroEPPFactory::build('RegistroEPPDomain');
    $objRegistroEPP->set('domain',$domain);
    $objRegistroEPP->set('language',$params['Language']);


    try {
        $objRegistroEPP->login($moduleparams);
    }
    catch (Exception $e){
        $values["error"] = $e->getMessage();
        return $values;
    }

    try {
        $objRegistroEPP->getInfo();
    }     catch (Exception $e){
        $values["error"] = $e->getMessage();
        return $values;
    }
    
    #logModuleCall('registrobr', 'save nameservers debug',$params,$objRegistroEPP);
    
    $OldNameservers = $objRegistroEPP->get('nameservers');

    $NewNameservers["ns1"] = $params["ns1"];
    $NewNameservers["ns2"] = $params["ns2"];
    $NewNameservers["ns3"] = $params["ns3"];
    $NewNameservers["ns4"] = $params["ns4"];
    $NewNameservers["ns5"] = $params["ns5"];

    $countNameservers = 0;
    foreach ($NewNameservers as $key => $value) {
        if (!(empty($value))) {
            $countNameservers += 1;
        }
    }

    if ( $countNameservers < 2) { #minimum 2 nameservers in .br policy
        $NewNameservers["ns1"] = "a.auto.dns.br";
        $NewNameservers["ns2"] = "b.auto.dns.br";
        $NewNameservers["ns3"] = "";
        $NewNameservers["ns4"] = "";
        $NewNameservers["ns5"] = "";
        
    }
    
    try {
        $result = $objRegistroEPP->updateNameServers($OldNameservers,$NewNameservers);
        if ($result === false) {
            $values["error"] = $objRegistroEPP->getMsgLang('domainnotfound');
            logModuleCall('registrobr', 'SaveNameservers error 2303', $params, $values["error"], '', array('BetaPassword','ProdPassword','ProdPassphrase'));
            return $values;
        }
    } catch (Exception $e){
        $values["error"] = $e->getMessage();
        logModuleCall('registrobr', 'SaveNameservers exception', $params, $values["error"], '', array('BetaPassword','ProdPassword','ProdPassphrase'));
        return $values;
    }

    return array(
                 'success' => true,
                 );
}


# Identificador do documento (CPF numerico 11 ou CNPJ numerico/alfanumerico 14) sem mascara,
# em maiusculas. Trata o zero a esquerda extra que o Registro.br devolve em CNPJ (15 posicoes).
function _registrobr_documentId($doc){
    $id = strtoupper(preg_replace('/[^0-9A-Za-z]/', '', (string) $doc));
    if (strlen($id) === 15 && $id[0] === '0' && isCnpjValid(substr($id,1))) {
        $id = substr($id,1);
    }
    return $id;
}

# Normaliza o documento do titular (CPF/CNPJ) para o formato canonico do Registro.br.
# Aceita CPF numerico e CNPJ numerico ou alfanumerico (novo formato).
function _registrobr_documentType($doc){
    $doc = (string) $doc;
    $id = _registrobr_documentId($doc);

    if ($id === '') {
        return NULL;
    }
    if (strlen($id) === 11 && ctype_digit($id)) {
        return isCpfValid($id) ? 'CPF' : NULL;
    }
    if (strlen($id) === 14) {
        return isCnpjValid($id) ? 'CNPJ' : NULL;
    }
    if (isCpfValid($doc)) {
        return 'CPF';
    }
    if (isCnpjValid($doc)) {
        return 'CNPJ';
    }

    return NULL;
}

# Formato canonico exigido no EPP (brorg:organization / brdomain:organization).
# Idempotente: aceita documento cru ou ja mascarado, 11/14/15 posicoes (o Registro.br
# devolve CNPJ com zero a esquerda, ver GetContactDetails).
function _registrobr_formatDocument($doc, $type){
    $id = _registrobr_documentId($doc);

    if ($type === 'CPF' && strlen($id) === 11 && ctype_digit($id)) {
        return substr($id,0,3).'.'.substr($id,3,3).'.'.substr($id,6,3).'-'.substr($id,9,2);
    }

    if ($type === 'CNPJ' && strlen($id) === 14) {
        return substr($id,0,2).'.'.substr($id,2,3).'.'.substr($id,5,3).'/'.substr($id,8,4).'-'.substr($id,12,2);
    }

    return $id;
}

function _registrobr_splitOrganization($raw){
    $raw = trim((string) $raw);
    if ($raw === '') {
        return array('', NULL);
    }

    # O EPP pode trazer "<documento> AAAA-MM-DD" (CPF + data de nascimento) ou so o documento.
    if (preg_match('/^(\S+)(?:\s+(\d{4}-\d{2}-\d{2}|\d{2}\/\d{2}\/\d{4}))?$/', $raw, $m)) {
        $doc = $m[1];
        $birth = isset($m[2]) ? $m[2] : NULL;
        if ($birth !== NULL && preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $birth, $d)) {
            $birth = $d[3].'-'.$d[2].'-'.$d[1];
        }
        return array($doc, $birth);
    }

    return array($raw, NULL);
}

# Normaliza a data de nascimento (DD/MM/AAAA ou AAAA-MM-DD) para Y-m-d; NULL se invalida.
function _registrobr_parseBirthdate($value){
    $value = trim((string) $value);
    if ($value === '') {
        return NULL;
    }

    $dt = NULL;
    foreach (array('d/m/Y', 'j/n/Y', 'Y-m-d', 'd-m-Y') as $fmt) {
        $d = DateTime::createFromFormat('!'.$fmt, $value);
        if ($d instanceof DateTime) {
            $errors = DateTime::getLastErrors();
            $clean = ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0));
            if ($clean && $d->format($fmt) === $value) {
                $dt = $d;
                break;
            }
        }
    }

    if ($dt === NULL) {
        return NULL;
    }

    $today = new DateTime('today');
    if ($dt > $today) {
        return NULL;
    }
    if ((int) $dt->format('Y') < 1900) {
        return NULL;
    }

    return $dt->format('Y-m-d');
}

function _registrobr_balanceLimit($moduleparams = null){
    if ($moduleparams === null) {
        $moduleparams = getregistrarconfigoptions('registrobr');
    }
    $v = $moduleparams['BalanceWarningLimit'] ?? '300';
    $v = str_replace(',', '.', trim((string)$v));
    return is_numeric($v) ? (float)$v : 300.0;
}

function _registrobr_isBillingError($errorMsg){
    $msg = (string)$errorMsg;
    if (strpos($msg, '2104') !== false) {
        return true;
    }
    if (function_exists('iconv')) {
        $n = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $msg);
        if ($n !== false) {
            $msg = $n;
        }
    }
    $msg = strtolower($msg);
    return (strpos($msg, 'credito insuficiente') !== false || strpos($msg, 'falha na cobranca') !== false);
}

function _registrobr_appendNoteField($table, $column, $id, $text, $needle = null){
    try {
        $current = (string) (\WHMCS\Database\Capsule::table($table)->where('id', (int)$id)->value($column) ?? '');
        if ($needle !== null && $needle !== '' && strpos($current, $needle) !== false) {
            return false;
        }
        $new = trim($current) === '' ? $text : $current . "\n" . $text;
        \WHMCS\Database\Capsule::table($table)->where('id', (int)$id)->update([$column => $new]);
        return true;
    } catch (\Throwable $e) {
        return false;
    }
}

function _registrobr_savePendingNotes($params, $domain, $errorMsg){
    $domainId = (int) ($params['domainid'] ?? 0);
    $clientId = (int) ($params['userid'] ?? 0);
    $orderId = 0;
    try {
        if ($domainId <= 0) {
            $row = \WHMCS\Database\Capsule::table('tbldomains')->where('domain', $domain)->first(['id','orderid','userid']);
        } else {
            $row = \WHMCS\Database\Capsule::table('tbldomains')->where('id', $domainId)->first(['id','orderid','userid']);
        }
        if ($row) {
            $domainId = (int) $row->id;
            $orderId = (int) ($row->orderid ?? 0);
            if ($clientId <= 0) {
                $clientId = (int) ($row->userid ?? 0);
            }
        }
    } catch (\Throwable $e) {
    }

    $clean = trim(preg_replace('/\s+/', ' ', (string) $errorMsg));
    $ticket = '';
    if (preg_match('/ticket\s+([0-9]+)/i', $clean, $m)) {
        $ticket = $m[1];
    }
    $note = '[Registro.br] Registro PENDENTE — domínio NÃO ativo: ' . substr($clean, 0, 500) . ' | ' . date('Y-m-d H:i:s');
    $needle = $ticket !== '' ? $ticket : null;

    if ($domainId > 0) {
        _registrobr_appendNoteField('tbldomains', 'additionalnotes', $domainId, $note, $needle);
    }
    if ($clientId > 0) {
        _registrobr_appendNoteField('tblclients', 'notes', $clientId, $note, $needle);
    }
    if ($orderId > 0) {
        _registrobr_appendNoteField('tblorders', 'notes', $orderId, $note, $needle);
    }
}

function _registrobr_computeBalanceStatus($code, $creditBalance, $limit){
    $code = (string)$code;
    if ($creditBalance !== null && $creditBalance !== '' && is_numeric($creditBalance)) {
        $b = (float)$creditBalance;
        if ($b <= 0) {
            return 'EMPTY';
        }
        if ($b <= $limit || $code === '300') {
            return 'LOW';
        }
        return 'OK';
    }
    if ($code === '300') {
        return 'LOW';
    }
    if (in_array($code, ['301', '302', '303'], true)) {
        return 'OK';
    }
    return null;
}

function _registrobr_setBalanceStatus($status, $logPrefix = ''){
    \WHMCS\Database\Capsule::table('tblconfiguration')->updateOrInsert(
        ['setting' => 'RegistrobrBalanceStatus'],
        ['value' => $status]
    );
    if ($logPrefix !== '' && function_exists('logActivity')) {
        try {
            logActivity($logPrefix);
        } catch (\Throwable $e) {
        }
    }
}

function registrobr_RegisterDomain($params){


    require_once('RegistroEPP/RegistroEPPFactory.class.php');
    require_once('isCnpjValid.php');
    require_once('isCpfValid.php');
    
       

    $domain = $params["original"]["sld"].".".$params["original"]["tld"];

    # Grab module parameters
    $moduleparams = _registrobr_Selector();

    #################################################################
    #    $objRegistroEPP = RegistroEPPFactory::build('RegistroEPPDomain');
    #    $objRegistroEPP->set('domain',$domain);
    #    $objRegistroEPP->set('language',$params['Language']);
    #
    #    try {
    #            $objRegistroEPP->login($moduleparams);
    #    }
    #    catch (Exception $e){
    #            $values["error"] = $e->getMessage();
    #            return $values;
    #    }
	#################################################################

    $isCPF = FALSE ;
    $isCNPJ = FALSE ;

    # O cliente pode digitar o documento com ou sem mascara; o envio ao EPP e
    # sempre no formato canonico.
    foreach (array('CPF', 'CNPJ', 'CPF ou CNPJ') as $documentoField) {
        if (empty($params['additionalfields'][$documentoField])) {
            continue;
        }

        $RegistrantTaxID = $params['additionalfields'][$documentoField] ;
        $documentoType = _registrobr_documentType($RegistrantTaxID) ;

        if ($documentoType === 'CPF') {
            $isCPF = TRUE ;
        }
        elseif ($documentoType === 'CNPJ') {
            $isCNPJ = TRUE ;
        }
    }

    $objRegistroEPPBrorg = RegistroEPPFactory::build('RegistroEPPBrorg');
    $objRegistroEPPBrorg->set('language',$params['Language'] ?? '');

    if (($isCPF == FALSE) and ($isCNPJ == FALSE)) {
            $values["error"] =$objRegistroEPPBrorg->getMsgLang("cpfcnpjrequired");
            //logModuleCall("registrobr",$values["error"],$params);
            logModuleCall('registrobr', 'ErroCPFCNPJ',  $params,$values["error"],'','',array('BetaPassword','ProdPassword','ProdPassphrase'));

            return $values;
    }

    $RegistrantTaxIDDigits = _registrobr_documentId($RegistrantTaxID);
    $RegistrantTaxID = _registrobr_formatDocument($RegistrantTaxIDDigits, $isCPF ? 'CPF' : 'CNPJ');

    # Registros novos .br com CPF exigem a data de nascimento do titular no
    # brdomain:organization, no formato "<cpf> AAAA-MM-DD".
    $RegistrantBirthdate = NULL;
    if ($isCPF) {
        $birthRaw = '';
        foreach (array('Data de nascimento', 'Data de Nascimento', 'Birth Date') as $birthField) {
            if (!empty($params['additionalfields'][$birthField])) {
                $birthRaw = $params['additionalfields'][$birthField];
                break;
            }
        }

        $RegistrantBirthdate = _registrobr_parseBirthdate($birthRaw);
        if ($RegistrantBirthdate === NULL) {
            $values['error'] = $objRegistroEPPBrorg->getMsgLang('birthdaterequired');
            logModuleCall('registrobr', 'ErroDataNascimento', array('domain' => $domain, 'documento' => $RegistrantTaxID, 'birthdate_raw' => $birthRaw), $values['error'], '', '', array('BetaPassword','ProdPassword','ProdPassphrase'));
            return $values;
        }
    }

    $regperiod = $params["regperiod"];


    # Get registrant details
    $name = $params["original"]["firstname"]." ".$params["original"]["lastname"];

    if ($isCPF) {
        $RegistrantOrgName = substr($RegistrantContactName,0,40);

    } else {
        $RegistrantOrgName = substr($params["original"]["companyname"],0,50);
        if (empty($RegistrantOrgName)) {
            $values['error'] = $objRegistroEPPBrorg->getMsgLang("companynamerequired");
            return $values;
        }
    }

    # Domain information and check provider

    $objRegistroEPPBrorg = RegistroEPPFactory::build('RegistroEPPBrorg');
    $objRegistroEPPBrorg->set('language',$params['Language']);
    $objRegistroEPPBrorg->set('domain',$domain);

    $objRegistroEPPBrorg->set('contactID',$RegistrantTaxID);
    $objRegistroEPPBrorg->set('contactIDDigits',$RegistrantTaxIDDigits);


    try {
        $objRegistroEPPBrorg->login($moduleparams);
        $objRegistroEPPBrorg->getInfo(true);

        $coderes = $objRegistroEPPBrorg->get('coderes');
        if($coderes == '1000'){
            # If it's already on the database, verify new domains can be registered
            $providerID = $objRegistroEPPBrorg->get('clID');
            $objRegistroEPPBrorg->verifyProvider($providerID,$moduleparams["Username"]);
        }
        else {
            # Company or individual not in the database, proceed to org contact creation
            $street1	= $params["original"]["address1"];
            $street2	= $params["original"]["address2"];
            $city	= $params["original"]["city"];
            $sp		= $objRegistroEPPBrorg->StateProvince($params["original"]["state"]);
            $pc		= $params["original"]["postcode"];
            $cc		= $params["original"]["country"];
            $email	= $params["original"]["email"];
            $voice	= substr($params["original"]["fullphonenumber"],1);

            $objRegistroEPPBrorg->set('domain',$domain);
            $objRegistroEPPBrorg->set('name',$name);
            $objRegistroEPPBrorg->set('street1',$street1);
            $objRegistroEPPBrorg->set('street2',$street2);
            $objRegistroEPPBrorg->set('street3',$street3);
            $objRegistroEPPBrorg->set('city',$city);
            $objRegistroEPPBrorg->set('sp',$sp);
            $objRegistroEPPBrorg->set('pc',$pc);
            $objRegistroEPPBrorg->set('cc',$cc);
            $objRegistroEPPBrorg->set('voice',$voice);
            $objRegistroEPPBrorg->set('email',$email);

            $objRegistroEPPBrorg->createData();


            $idt = $objRegistroEPPBrorg->get('id');

            # Create Org
            $objRegistroEPPRegistrant = RegistroEPPFactory::build('RegistroEPPBrorg');
            $objRegistroEPPRegistrant->set('language',$params['Language']);

            $objRegistroEPPRegistrant->set('netClient',$objRegistroEPPBrorg->get('netClient'));
            $objRegistroEPPRegistrant->set('domain',$domain);
            $objRegistroEPPRegistrant->set('contactID',$RegistrantTaxID);
            $objRegistroEPPRegistrant->set('contactIDDigits',$RegistrantTaxIDDigits);
            $objRegistroEPPRegistrant->set('idt',$idt);

            $objRegistroEPPRegistrant->set('name',$name);
            $objRegistroEPPRegistrant->set('street1',$street1);
            $objRegistroEPPRegistrant->set('street2',$street2);
            $objRegistroEPPRegistrant->set('street3',$street3);

            $objRegistroEPPRegistrant->set('city',$city);
            $objRegistroEPPRegistrant->set('sp',$sp);
            $objRegistroEPPRegistrant->set('pc',$pc);
            $objRegistroEPPRegistrant->set('cc',$cc);
            $objRegistroEPPRegistrant->set('voice',$voice);
            $objRegistroEPPRegistrant->set('email',$email);

            $objRegistroEPPRegistrant->createOrgData();
        }

    }
    catch (Exception $e){
        $values["error"] = $e->getMessage();
        return $values;
    }



        # Create domain

    #ensure domain is created without delay; actual nameservers updated later
    
    $Nameservers["ns1"] = "a.auto.dns.br";
    $Nameservers["ns2"] = "b.auto.dns.br";
    
    $objRegistroEPPNewDomain = RegistroEPPFactory::build('RegistroEPPDomain');
    $objRegistroEPPNewDomain->set('language',$params['Language']);
    $objRegistroEPPNewDomain->set('netClient',$objRegistroEPPBrorg->get('netClient'));

    $objRegistroEPPNewDomain->set('domain',$domain);
    $objRegistroEPPNewDomain->set('regperiod',$regperiod);
    $objRegistroEPPNewDomain->set('contactIDDigits',$RegistrantTaxIDDigits);
    $objRegistroEPPNewDomain->set('contactID',$RegistrantTaxID);
    if ($RegistrantBirthdate !== NULL) {
        $objRegistroEPPNewDomain->set('birthdate',$RegistrantBirthdate);
    }
    $objRegistroEPPNewDomain->set('tech',$moduleparams['TechC']);


    try {
        $objRegistroEPPNewDomain->createDomain($Nameservers);
    }
    catch (Exception $e){
        $errorMsg = $e->getMessage();
        
        // Falha de cobrança do Registro.br (ex.: EPP 2104 'Falha na cobrança' / 'Crédito insuficiente')
        if (_registrobr_isBillingError($errorMsg)) {
            if (in_array($params['MonitorBalance'] ?? '', ['on', 'Yes'], true)) {
                _registrobr_setBalanceStatus('EMPTY', 'Registro.br saldo status=EMPTY (erro de cobrança 2104): ' . substr(preg_replace('/\s+/', ' ', $errorMsg), 0, 200));
            } else if (function_exists('logActivity')) {
                try {
                    logActivity('Registro.br EPP billing error: ' . substr(preg_replace('/\s+/', ' ', $errorMsg), 0, 240));
                } catch (\Throwable $e) {
                }
            }
        }
        
        if (strpos($errorMsg, 'REGISTRO_PENDENTE') !== false) {
            _registrobr_savePendingNotes($params, $domain, $errorMsg);
            if (function_exists('logActivity')) {
                try {
                    logActivity('Registro.br: ' . substr($errorMsg, 0, 240));
                } catch (\Throwable $e) {
                }
            }
        }

        $values["error"] = $errorMsg;
        return $values;
    }
    
    return array(
        'success' => true,
    );


}



# Function to renew domain

function registrobr_RenewDomain($params){

    require_once('RegistroEPP/RegistroEPPFactory.class.php');

    $domain = $params["sld"].".".$params["tld"];
    $regperiod = $params["regperiod"];


    # Grab module parameters
    $moduleparams = _registrobr_Selector();
    
    
    $objRegistroEPP = RegistroEPPFactory::build('RegistroEPPDomain');
    $objRegistroEPP->set('language',$params['Language']);
    $objRegistroEPP->set('domain',$domain);

    try {
        $objRegistroEPP->login($moduleparams);
    }
    catch (Exception $e){
        $values["error"] = $e->getMessage();
        return $values;
    }

    try {
        //Request domain info
        $objRegistroEPP->getInfo();
        $objRegistroEPP->set('regperiod',$regperiod);
        $objRegistroEPP->renewDomain();
        $values['expirydate'] = $objRegistroEPP->get('exDate');

    }
    catch (Exception $e){
        $errorMsg = $e->getMessage();
        
        // Falha de cobrança do Registro.br (ex.: EPP 2104 'Falha na cobrança' / 'Crédito insuficiente')
        if (_registrobr_isBillingError($errorMsg)) {
            if (in_array($params['MonitorBalance'] ?? '', ['on', 'Yes'], true)) {
                _registrobr_setBalanceStatus('EMPTY', 'Registro.br saldo status=EMPTY (erro de cobrança 2104): ' . substr(preg_replace('/\s+/', ' ', $errorMsg), 0, 200));
            } else if (function_exists('logActivity')) {
                try {
                    logActivity('Registro.br EPP billing error: ' . substr(preg_replace('/\s+/', ' ', $errorMsg), 0, 240));
                } catch (\Throwable $e) {
                }
            }
        }
        
        $values["error"] = $errorMsg;
        return $values;
    }

    return array(
        'success' => true,
    );

}


# Function to grab contact details

function registrobr_GetContactDetails($params) {


    /*
     Array
    (
    [domainid] => 54
    [sld] => toccos17
    [tld] => com.br
    [regperiod] => 1
    [registrar] => registrobr
    [Certificate] =>
    [CNPJ] => 1
    [CPF] => 1
    [FinanceDept] => 1
    [Language] => English
    [Passphrase] =>
    [Password] =>
    [TechC] =>
    [TechDept] => 1
    [TestMode] => on
    [Username] => 237
    )
     */

    # Include CPF and CNPJ stuff we need
    require_once 'isCnpjValid.php';
    require_once 'isCpfValid.php';

    require_once('RegistroEPP/RegistroEPPFactory.class.php');
    
    # Grab module parameters
    $moduleparams = _registrobr_Selector();

    $domain = $params["sld"].".".$params["tld"];

    $objRegistroEPP = RegistroEPPFactory::build('RegistroEPPDomain');
    $objRegistroEPP->set('domain',$domain);
    $objRegistroEPP->set('language',$moduleparams['Language']);

    # O upstream chamava _registrobr_getTickets() aqui, funcao que nunca existiu no modulo
    # (registrobr/whmcs-registrobr-epp@master chama e nao define). Resultado: Fatal error
    # "Call to undefined function" e HTTP 500 em clientarea.php?action=domaincontacts.
    # O valor nunca era usado nesta funcao, entao a chamada foi removida.


  
    
        try {

            $objRegistroEPP->login($moduleparams);


            $objRegistroEPP->getInfo();
            $providerID = $objRegistroEPP->get('clID');
               $objRegistroEPP->verifyProvider($providerID,$moduleparams["Username"]);
         }
        catch (Exception $e){
            $coderes = $objRegistroEPP->get('coderes');
            if($coderes != '2303' and $coderes != '1000'){
                $values["error"] = $e->getMessage();
                return $values;
            }
        }
   

    $contacts = $objRegistroEPP->get('contacts');

    foreach ($contacts as $key => $value){
        $Contacts[ucfirst($key)] = $value;
    }


    $RegistrantTaxID = $objRegistroEPP->get('organization');
    # organization pode vir como "<documento> AAAA-MM-DD" (CPF + data de nascimento)
    list($RegistrantTaxID, $RegistrantBirthdateEPP) = _registrobr_splitOrganization($RegistrantTaxID);
    $RegistrantTaxIDDigits = _registrobr_documentId($RegistrantTaxID);
    $RegistrantDocType = _registrobr_documentType($RegistrantTaxIDDigits);
    $RegistrantTaxID = _registrobr_formatDocument($RegistrantTaxIDDigits, $RegistrantDocType);

    try {
        #Get info about the brorg
        $objRegistroEPPBrorg = RegistroEPPFactory::build('RegistroEPPBrorg');
        $objRegistroEPPBrorg->set('language',$params['Language']);

        $objRegistroEPPBrorg->set('netClient',$objRegistroEPP->get('netClient'));
        $objRegistroEPPBrorg->set('domain',$domain);
        $objRegistroEPPBrorg->set('contactID',$RegistrantTaxID);
        $objRegistroEPPBrorg->set('contactIDDigits',$RegistrantTaxIDDigits);
        $objRegistroEPPBrorg->getInfo();
    }
    catch(Exception $e){
        $values["error"] = $e->getMessage();
        return $values;
    }
    $Contacts["Registrant"]= $objRegistroEPPBrorg->get('contact');

    # O bloco da organizacao (brorg) traz o endereco completo. O contact:info dos
    # handles de contato de .br volta sem street/sp/pc/voice (medido em producao),
    # entao guardamos o bloco bom para preencher o que vier vazio.
    $orgDefaults = array(
        'street1' => $objRegistroEPPBrorg->get('street1'),
        'street2' => $objRegistroEPPBrorg->get('street2'),
        'street3' => $objRegistroEPPBrorg->get('street3'),
        'city'    => $objRegistroEPPBrorg->get('city'),
        'sp'      => $objRegistroEPPBrorg->get('sp'),
        'pc'      => $objRegistroEPPBrorg->get('pc'),
        'cc'      => $objRegistroEPPBrorg->get('cc'),
        'voice'   => $objRegistroEPPBrorg->get('voice'),
        'email'   => $objRegistroEPPBrorg->get('email'),
    );

    $Name = $objRegistroEPPBrorg->get('name');
    #Get Info about the brorg

    # Companies have both company name and contact name, individuals only have their own name
    if (isCnpjValid($RegistrantTaxIDDigits)==TRUE) {
        $values["Registrant"][$objRegistroEPPBrorg->getMsgLang("companynamefield")] = $Name;
    }
    else {
        $values["Registrant"][$objRegistroEPPBrorg->getMsgLang("fullnamefield")] = $Name;
    }

    #Get Org, Adm and Tech Contacts

    foreach ($Contacts as $key => $value) {

        if($key == 'Billing') continue;

        try {
            $objRegistroEPPBrorg->set('contactID','');
            $objRegistroEPPBrorg->set('contactIDDigits',$value);
            $objRegistroEPPBrorg->getInfo();
        }
        catch(Exception $e){
            $values["error"] = $e->getMessage();
            return $values;
        }

        # Fallback para o bloco da organizacao quando o contact:info vier vazio.
        $contactField = function($field) use ($objRegistroEPPBrorg, $orgDefaults) {
            $v = $objRegistroEPPBrorg->get($field);
            if ($v === null || trim((string) $v) === '') {
                return isset($orgDefaults[$field]) ? $orgDefaults[$field] : $v;
            }
            return $v;
        };
        $values[$key][$objRegistroEPPBrorg->getMsgLang("fullnamefield")] = $objRegistroEPPBrorg->get('name');
        $values[$key][$objRegistroEPPBrorg->getMsgLang("streetnamefield")] = $contactField('street1');
        $values[$key][$objRegistroEPPBrorg->getMsgLang("streetnumberfield")] = $contactField('street2');
        $values[$key][$objRegistroEPPBrorg->getMsgLang("addresscomplementsfield")] = $contactField('street3');
        $values[$key][$objRegistroEPPBrorg->getMsgLang("citynamefield")] = $contactField('city');
        $values[$key][$objRegistroEPPBrorg->getMsgLang("stateprovincefield")] = $contactField('sp');
        $values[$key][$objRegistroEPPBrorg->getMsgLang("zipcodefield")] = $contactField('pc');
        $values[$key][$objRegistroEPPBrorg->getMsgLang("countrycodefield")] = $contactField('cc');
        $values[$key][$objRegistroEPPBrorg->getMsgLang("phonenumberfield")] = $contactField('voice');
        $values[$key]["Email"] = $contactField('email');

    }
    /*

     Array
(
    [Registrant] => Array
        (
            [Full Name] => Flávio Novo Client Yanai
            [Street Name] => Av Nações Unidas, 333
            [Street Number] => 2222
            [Address Complements] =>
            [City] => São Paulo
            [State or Province] => SP
            [Zip code] => 03182-040
            [Country] => BR
            [Phone] => +55.33343434
            [Email] => flavio2.yanai@gmail.com
        )

    [Admin] => Array
        (
            [Full Name] => Flávio Novo Client Yanai
            [Street Name] => Av Nações Unidas, 333
            [Street Number] => 2222
            [Address Complements] =>
            [City] => São Paulo
            [State or Province] => SP
            [Zip code] => 03182-040
            [Country] => BR
            [Phone] => +55.33343434
            [Email] => flavio2.yanai@gmail.com
        )

    [Tech] => Array
        (
            [Full Name] => Flávio Novo Client Yanai
            [Street Name] => Av Nações Unidas, 333
            [Street Number] => 2222
            [Address Complements] =>
            [City] => São Paulo
            [State or Province] => SP
            [Zip code] => 03182-040
            [Country] => BR
            [Phone] => +55.33343434
            [Email] => flavio2.yanai@gmail.com
        )

)

     */

    return $values;
}

# Function to save contact details

function registrobr_SaveContactDetails($params) {

    /*

     * Array
(
    [domainid] => 54
    [sld] => toccos17
    [tld] => com.br
    [regperiod] => 1
    [registrar] => registrobr
    [contactdetails] => Array
        (
            [Registrant] => Array
                (
                    [Full Name] => Flavio Newest Yanai
                    [Street Name] => Av Nacoes Unidas, 444
                    [Street Number] => 1111
                    [Address Complements] => 1111
                    [City] => Sao Paulo
                    [State or Province] => SP
                    [Zip code] => 03182-040
                    [Country] => BR
                    [Phone] => +55.33343434
                    [Email] => flavio2.yanai@gmail.com
                )

            [Admin] => Array
                (
                    [Full Name] => Flavio Novo Client Yanai2
                    [Street Name] => Av Nacoes Unidas, 2222
                    [Street Number] => 2222
                    [Address Complements] =>
                    [City] => Sao Paulo
                    [State or Province] => SP
                    [Zip code] => 03182-040
                    [Country] => BR
                    [Phone] => +55.33343434
                    [Email] => flavio2.yanai@gmail.com
                )

            [Tech] => Array
                (
                    [Full Name] => Flavio Novo Client Yanai
                    [Street Name] => Av Nacoes Unidas, 3333
                    [Street Number] => 3333
                    [Address Complements] =>
                    [City] => Sao Paulo
                    [State or Province] => SP
                    [Zip code] => 03182-040
                    [Country] => BR
                    [Phone] => +55.33343434
                    [Email] => flavio2.yanai@gmail.com
                )

        )

    [original] => Array
        (
            [domainid] => 54
            [sld] => toccos17
            [tld] => com.br
            [regperiod] => 1
            [registrar] => registrobr
            [contactdetails] => Array
                (
                    [Registrant] => Array
                        (
                            [Full Name] => Flávio Newest Yanai
                            [Street Name] => Av Nações Unidas, 444
                            [Street Number] => 1111
                            [Address Complements] => 1111
                            [City] => São Paulo
                            [State or Province] => SP
                            [Zip code] => 03182-040
                            [Country] => BR
                            [Phone] => +55.33343434
                            [Email] => flavio2.yanai@gmail.com
                        )

                    [Admin] => Array
                        (
                            [Full Name] => Flávio Novo Client Yanai2
                            [Street Name] => Av Nações Unidas, 2222
                            [Street Number] => 2222
                            [Address Complements] =>
                            [City] => São Paulo
                            [State or Province] => SP
                            [Zip code] => 03182-040
                            [Country] => BR
                            [Phone] => +55.33343434
                            [Email] => flavio2.yanai@gmail.com
                        )

                    [Tech] => Array
                        (
                            [Full Name] => Flávio Novo Client Yanai
                            [Street Name] => Av Nações Unidas, 3333
                            [Street Number] => 3333
                            [Address Complements] =>
                            [City] => São Paulo
                            [State or Province] => SP
                            [Zip code] => 03182-040
                            [Country] => BR
                            [Phone] => +55.33343434
                            [Email] => flavio2.yanai@gmail.com
                        )

                )

        )

    [Certificate] =>
    [CNPJ] => 1
    [CPF] => 1
    [FinanceDept] => 1
    [Language] => English
    [Passphrase] =>
    [Password] =>
    [TechC] =>
    [TechDept] => 1
    [TestMode] => on
    [Username] => 237
)
﻿
     */

    # If nothing was changed, return
    if ($params["contactdetails"]==$params["original"]["contactdetails"]) {
        $values=array();
        return $values;
    }

    # Include CPF and CNPJ stuff we need
    require_once 'isCnpjValid.php';
    require_once 'isCpfValid.php';

    require_once('RegistroEPP/RegistroEPPFactory.class.php');

    $domain = $params["original"]["sld"].".".$params["original"]["tld"];
    //must be used the original info

    # Grab module parameters
    $moduleparams = _registrobr_Selector();

    $objRegistroEPP = RegistroEPPFactory::build('RegistroEPPDomain');
    $objRegistroEPP->set('domain',$domain);
    $objRegistroEPP->set('language',$params['Language']);



        try {

            $objRegistroEPP->login($moduleparams);

            //Request domain info


            $objRegistroEPP->getInfo();

            $providerID = $objRegistroEPP->get('clID');
            $objRegistroEPP->verifyProvider($providerID,$moduleparams["Username"]);

        }
        catch (Exception $e){
            $coderes = $objRegistroEPP->get('coderes');
            if($coderes != '2303' and $coderes != '1000'){
                $values["error"] = $e->getMessage();
                return $values;
            }
        }
        # verifyProvider() acima fica dentro do try e a excecao e engolida quando
        # coderes == '1000'; sem esta checagem o Save seguiria em dominio de outro
        # provedor e criaria contatos orfaos (domain:update/brorg:update seriam negados).
        $providerID = trim((string) $objRegistroEPP->get('clID'));
        $ourProviderID = trim((string) ($moduleparams['Username'] ?? ''));
        if ($providerID !== '' && $ourProviderID !== '' && $providerID !== $ourProviderID) {
            $values["error"] = RegistroEPPFactory::build('RegistroEPPBrorg')->getMsgLang('savecontactnotalloweed');
            return $values;
        }

        # Check results
        $coderes = $objRegistroEPP->get('coderes');

        # O ticket do pedido pendeu no EPP e nao e persistido pelo modulo; sem fonte de dado
        # a variavel fica vazia e o ramo "Domain pending" continua inativo, como hoje.
        $ticket = '';

        if ($coderes == '1000' and $ticket != '') {//Domain pending
            $values["error"] = $objRegistroEPP->getMsgLang("domainpending");
            return $values;
        }

    





    $contacts = $objRegistroEPP->get('contacts');

    $RegistrantTaxID = $objRegistroEPP->get('organization');
    # organization pode vir como "<documento> AAAA-MM-DD" (CPF + data de nascimento)
    list($RegistrantTaxID, $RegistrantBirthdateEPP) = _registrobr_splitOrganization($RegistrantTaxID);

    foreach ($contacts as $key => $value){
        $Contacts[ucfirst($key)] = $value;
    }

    $RegistrantTaxIDDigits = _registrobr_documentId($RegistrantTaxID);
    $RegistrantDocType = _registrobr_documentType($RegistrantTaxIDDigits);
    $RegistrantTaxID = _registrobr_formatDocument($RegistrantTaxIDDigits, $RegistrantDocType);

    try {
        #Get info about the brorg
        $objRegistroEPPBrorg = RegistroEPPFactory::build('RegistroEPPBrorg');
        $objRegistroEPPBrorg->set('language',$params['Language']);

        $objRegistroEPPBrorg->set('netClient',$objRegistroEPP->get('netClient'));
        $objRegistroEPPBrorg->set('domain',$domain);
        $objRegistroEPPBrorg->set('contactID',$RegistrantTaxID);
        $objRegistroEPPBrorg->set('contactIDDigits',$RegistrantTaxIDDigits);
        $objRegistroEPPBrorg->getInfo();
    }
    catch(Exception $e) {
        $values["error"] = $e->getMessage();
        return $values;
    }
    $Contacts["Registrant"]= $objRegistroEPPBrorg->get('contact');

    $Name = $objRegistroEPPBrorg->get('name');
    #Get Info about the brorg

    # Companies have both company name and contact name, individuals only have their own name
    if (isCnpjValid($RegistrantTaxIDDigits)==TRUE) {
        $values["Registrant"][$objRegistroEPPBrorg->getMsgLang("companynamefield")] = $Name;
    }
    else {
        $values["Registrant"][$objRegistroEPPBrorg->getMsgLang("fullnamefield")] = $Name;
    }



    # This flag will signal the need for doing a domain update or not
    $DomainUpdate = FALSE ;

    # This flag will signal the need for doing a brorg update or not
    $OrgUpdate = FALSE ;

    # Verify which contacts need updating
    $ContactTypes = array ("Registrant","Admin","Tech");
    $NewContactsID = array();
    $objNewContacts = array();

    foreach ($ContactTypes as $type)  {
        /*
        [Full Name] => Flaavio Toccos Yanaica
        [Street Name] => Av. Nacoes Unidas. 333
        [Street Number] => 1111
        [Address Complements] => 2222
        [City] => Sao Paulo
        [State or Province] => SP
        [Zip code] => 03182-040
        [Country] => BR
        [Phone] => +55.38183343
        [Email] => fkyanai7@gmail.com
        )
        */
        $cdetails = $params["contactdetails"][$type];

        //work around  when WHMCS uses the owner contact details the indexes are different ...

        if(count($cdetails) > 10){

            $index_fullname = "Full Name";
            $index_company = "Company Name";
            $index_street1 = "Street";
            $index_street2 = "Address 1";
            $index_street3 = "Address 2";
            $index_city    = "City";
            $index_sp = "Region";
            $index_pc = "ZIP";
            $index_cc = "Country";
            $index_voice = "Phone";

        }
        else {
            $objRegistroEPPBrorg->set('language',$params['Language']);

            $index_fullname = $objRegistroEPPBrorg->getMsgLang("fullnamefield");
            $index_company  = $objRegistroEPPBrorg->getMsgLang("companynamefield");
            $index_street1  = $objRegistroEPPBrorg->getMsgLang("streetnamefield");
            $index_street2  = $objRegistroEPPBrorg->getMsgLang("streetnumberfield");
            $index_street3  = $objRegistroEPPBrorg->getMsgLang("addresscomplementsfield");
            $index_city     = $objRegistroEPPBrorg->getMsgLang("citynamefield");
            $index_sp       = $objRegistroEPPBrorg->getMsgLang("stateprovincefield");
            $index_pc       = $objRegistroEPPBrorg->getMsgLang("zipcodefield");
            $index_cc        = $objRegistroEPPBrorg->getMsgLang("countrycodefield");
            $index_voice    = $objRegistroEPPBrorg->getMsgLang("phonenumberfield");
        }
        //work around



        $name = !empty($cdetails[$index_fullname]) ? $cdetails[$index_fullname] : '';
        $street1 = !empty($cdetails[$index_street1]) ? $cdetails[$index_street1] : '';
        $street2 = !empty($cdetails[$index_street2]) ? $cdetails[$index_street2] : '';
        $street3 = !empty($cdetails[$index_street3]) ? $cdetails[$index_street3] : '';
        $city = !empty($cdetails[$index_city]) ? $cdetails[$index_city] : '';
        $sp = !empty($cdetails[$index_sp]) ? $cdetails[$index_sp] : '';
        $pc = !empty($cdetails[$index_pc]) ? $cdetails[$index_pc] : '';
        $cc = !empty($cdetails[$index_cc]) ? $cdetails[$index_cc] : '';
        $voice = !empty($cdetails[$index_voice]) ? $cdetails[$index_voice] : '';
        $email = !empty($cdetails["Email"]) ? $cdetails["Email"] : '';

        $sp    = $objRegistroEPPBrorg->StateProvince($sp);


        $objRegistroEPPBrorg = RegistroEPPFactory::build('RegistroEPPBrorg');
        $objRegistroEPPBrorg->set('language',$params['Language']);

        $objRegistroEPPBrorg->set('netClient',$objRegistroEPP->get('netClient'));
        $objRegistroEPPBrorg->set('domain',$domain);
        $objRegistroEPPBrorg->set('contactID',$RegistrantTaxID);
        $objRegistroEPPBrorg->set('contactIDDigits',$RegistrantTaxIDDigits);

        $objRegistroEPPBrorg->set('name',$name);
        $objRegistroEPPBrorg->set('street1',$street1);
        $objRegistroEPPBrorg->set('street2',$street2);
        $objRegistroEPPBrorg->set('street3',$street3);

        $objRegistroEPPBrorg->set('city',$city);
        $objRegistroEPPBrorg->set('sp',$sp);
        $objRegistroEPPBrorg->set('pc',$pc);
        $objRegistroEPPBrorg->set('cc',$cc);
        $objRegistroEPPBrorg->set('voice',$voice);
        $objRegistroEPPBrorg->set('email',$email);

        try {
            $objRegistroEPPBrorg->createData();
        }
        catch (Exception $e){
            $values["error"] = $e->getMessage();
            return $values;
        }
        $NewContactsID[$type] = $objRegistroEPPBrorg->get('id');
        $objNewContacts[$type] = $objRegistroEPPBrorg;

        if ($type!="Registrant") {
            $DomainUpdate=TRUE;
        }
        else {
            $OrgUpdate=TRUE;
            //$OrgContactXML=$request;
        }

    }

    if ($DomainUpdate == TRUE) {
        $NewContactsID["Billing"] = $NewContactsID["Admin"];

        try {
            //obj Domain
            $objRegistroEPP->updateInfo($Contacts,$NewContactsID);
        }
        catch(Exception $e){
            $values["error"] = $e->getMessage();
            return $values;
        }
    }

    if ($OrgUpdate == TRUE){
        try {
            #Get info about the brorg
            $objRegistroEPPBrorg = RegistroEPPFactory::build('RegistroEPPBrorg');
            $objRegistroEPPBrorg->set('language',$params['Language']);

            $objRegistroEPPBrorg->set('netClient',$objRegistroEPP->get('netClient'));
            $objRegistroEPPBrorg->set('domain',$domain);
            $objRegistroEPPBrorg->set('contactID',$RegistrantTaxID);
            $objRegistroEPPBrorg->set('contactIDDigits',$RegistrantTaxIDDigits);
            $objRegistroEPPBrorg->getInfo();
        }
        catch(Exception $e) {
            $values["error"] = $e->getMessage();
            return $values;
        }
        //Get current org contact
        $Contacts["Registrant"]= $objRegistroEPPBrorg->get('contact');

        if (isCpfValid($RegistrantTaxIDDigits)==TRUE) {
            $companyname = $objRegistroEPPBrorg->get('name');
        }
        else {
            $companyname =( empty($params["contactdetails"]["Registrant"][$objRegistroEPPBrorg->getMsgLang("companynamefield")]) ? $params["contactdetails"]["Registrant"]["Company Name"] : $params["contactdetails"]["Registrant"][$objRegistroEPPBrorg->getMsgLang("companynamefield")]);
        }

        if (isCnpjValid($RegistrantTaxIDDigits)) {
            $responsible = $objRegistroEPPBrorg->get('name');
        }

        $objReg = $objNewContacts["Registrant"];

        $objNewRegistroEPPBrorg = RegistroEPPFactory::build('RegistroEPPBrorg');
        $objNewRegistroEPPBrorg->set('language',$params['Language']);

        $objNewRegistroEPPBrorg->set('netClient',$objRegistroEPP->get('netClient'));
        $objNewRegistroEPPBrorg->set('domain',$domain);
        $objNewRegistroEPPBrorg->set('contactID',$RegistrantTaxID);
        $objNewRegistroEPPBrorg->set('contactIDDigits',$RegistrantTaxIDDigits);
        $objNewRegistroEPPBrorg->set('name',$objReg->get('name'));
        $objNewRegistroEPPBrorg->set('street1',$objReg->get('street1'));
        $objNewRegistroEPPBrorg->set('street2',$objReg->get('street2'));
        $objNewRegistroEPPBrorg->set('street3',$objReg->get('street3'));
        $objNewRegistroEPPBrorg->set('city',$objReg->get('city'));
        $objNewRegistroEPPBrorg->set('sp',$objReg->get('sp'));
        $objNewRegistroEPPBrorg->set('pc',$objReg->get('pc'));
        $objNewRegistroEPPBrorg->set('cc',$objReg->get('cc'));
        $objNewRegistroEPPBrorg->set('voice',$objReg->get('voice'));
        $objNewRegistroEPPBrorg->set('email',$objReg->get('email'));
        $objNewRegistroEPPBrorg->set('responsible',$objReg->get('name'));


        try {
            $objNewRegistroEPPBrorg->updateInfo($Contacts,$NewContactsID);
        }
        catch(Exception $e){
            $values["error"] = $e->getMessage();
            return $values;
        }
    }

    $values = array();

    return $values;
}

# Domain Delete (used in .br only for Add Grace Period)
function registrobr_RequestDelete($params) {
    require_once('RegistroEPP/RegistroEPPFactory.class.php');

    $domain = $params["sld"].".".$params["tld"];

    # Grab module parameters
    $moduleparams = _registrobr_Selector();

    $objRegistroEPPDomain = RegistroEPPFactory::build('RegistroEPPDomain');
    $objRegistroEPPDomain->set('domain',$domain);
    $objRegistroEPPDomain->set('language',$params['Language']);


    try {
        $objRegistroEPPDomain->login($moduleparams);
        $objRegistroEPPDomain->deleteDomain();

        $coderes = $objRegistroEPPDomain->get('coderes');
    }
    catch (Exception $e){
        $values["error"] = $e->getMessage();
        return $values;
    }
    #If unknown domain, could be a ticket

    if($coderes == '2303') {
            $values = registrobr_Getnameservers($params);

            # If no error, domain is still a ticket, so we remove the nameservers to prevent it becoming a domain
            if (empty($values["error"])) {
                $setparams=$params;
                $setparams["ns1"]='';
                $setparams["ns2"]='';
                $setparams["ns3"]='';
                $setparams["ns4"]='';
                $setparams["ns5"]='';

                $values = registrobr_SaveNameservers($setparams);
                if (empty($values["error"])) {
                    $values=array();
                    return $values ;
                }
            }
    }

}

function registrobr_Sync($params) {

    /*
     *
     Array
(
    [Certificate] =>
    [CNPJ] => 1
    [CPF] => 1
    [FinanceDept] => 1
    [Language] => Portuguese
    [Passphrase] =>
    [Password] =>
    [Sender] => root
    [TechC] =>
    [TechDept] => 2
    [TestMode] => on
    [Username] => 237
    [domainid] => 78
    [domain] => toccos28.com.br
    [sld] => toccos28
    [tld] => com.br
    [registrar] => registrobr
    [status] => Active
)
     */



    require_once('RegistroEPP/RegistroEPPFactory.class.php');


    # Grab variables
    $domain = $params['domain'];
    $domainid = $params['domainid'];
    $moduleparams = _registrobr_Selector();
    
    

    #if($TESTMODE){
    #_registrobr_test($domainid,$domain,$moduleparams);
    #}


    $objRegistroEPPDomain = RegistroEPPFactory::build('RegistroEPPDomain');


    $objRegistroEPPDomain->set('domain',$domain);
    $objRegistroEPPDomain->set('language',$params['Language']);

    try {
        $objRegistroEPPDomain->login($moduleparams);
        $objRegistroEPPDomain->getInfo();

    }
    catch (Exception $e){

        $values["error"] = $e->getMessage();
        $error = $e->getMessage();
        $objRegistroEPPDomain->error('syncdomainnevercreated',$error,'');

        return $values;
    }

    $createdate = $objRegistroEPPDomain->get('crDate');
    $values['registrationdate'] = $createdate;


    $nextduedate = $objRegistroEPPDomain->get('exDate');
    $holdreasons = $objRegistroEPPDomain->get('onHoldReason');


    if (count($holdreasons) > 0) {
        foreach ($holdreasons as $hr){
            if (array_search("billing",$hr)!=FALSE) {
                $values['expired'] = true;
                $values['expirydate'] = $nextduedate;
            }
        }
    }
    else {
        $values['active'] = true;
        $values['expirydate'] = $nextduedate;
    }


    return $values;

}







function _registrobr_Selector(){

    $params = getregistrarconfigoptions('registrobr');
    $output = $params;

    if ($params["TestMode"] == "Beta") {
        $output["Server"] = "beta.registro.br" ;
        $output["Certificate"] = ROOTDIR . '/modules/registrars/registrobr/client-pwd.pem';
        $output["Username"] = html_entity_decode((string) $params["BetaUsername"], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $output["Password"] = html_entity_decode((string) $params["BetaPassword"], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $output["Passphrase"] = "shepp";
    }
    else {
        $output["Server"] = "epp.registro.br" ;
        $output["Certificate"] = $params["ProdCertificate"];
        $output["Username"] = html_entity_decode((string) $params["ProdUsername"], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $output["Password"] = html_entity_decode((string) $params["ProdPassword"], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $output["Passphrase"] = html_entity_decode((string) $params["ProdPassphrase"], ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    return $output;
}

?>
