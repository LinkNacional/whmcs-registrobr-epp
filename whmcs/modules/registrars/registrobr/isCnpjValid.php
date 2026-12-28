<?php
    /**
     * isCnpjValid
     *
     * Esta função testa se um Cnpj é valido ou não. 
     *
     * @author    Raoni Botelho Sporteman <raonibs@gmail.com>
     * @version    1.0 Debugada em 27/09/2011 no PHP 5.3.8
     * @param    string        $cnpj            Guarda o Cnpj como ele foi digitado pelo cliente
     * @param    array        $num            Guarda apenas os números do Cnpj
     * @param    boolean        $isCnpjValid    Guarda o retorno da função
     * @param    int            $multiplica     Auxilia no Calculo dos Dígitos verificadores
     * @param    int            $soma            Auxilia no Calculo dos Dígitos verificadores
     * @param    int            $resto            Auxilia no Calculo dos Dígitos verificadores
     * @param    int            $dg                Dígito verificador
     * @return    boolean                        "true" se o Cnpj é válido ou "false" caso o contrário
     *
     */
     
     function isCnpjValid($cnpj)
         {
            // Aceita CNPJ numerico e o novo CNPJ alfanumerico (12 posicoes [0-9A-Z] + 2 digitos verificadores).
            // O calculo dos DVs usa o valor ASCII-48 de cada caractere nas 12 primeiras posicoes.
            $raw = strtoupper(preg_replace('/[^0-9A-Za-z]/', '', (string) $cnpj));

            if (!preg_match('/^[0-9A-Z]{12}[0-9]{2}$/', $raw)) {
                return false;
            }
            if (preg_match('/^0+$/', $raw)) {
                return false;
            }

            $values = array();
            for ($i = 0; $i < 12; $i++) {
                $values[$i] = ord($raw[$i]) - 48;
            }

            $w1 = array(5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2);
            $sum = 0;
            for ($i = 0; $i < 12; $i++) {
                $sum += $values[$i] * $w1[$i];
            }
            $r = $sum % 11;
            $d1 = ($r < 2) ? 0 : 11 - $r;
            if ($d1 !== (int) $raw[12]) {
                return false;
            }

            $values[12] = $d1;
            $w2 = array(6, 5, 4, 3, 2, 9, 8, 7, 6, 5, 4, 3, 2);
            $sum = 0;
            for ($i = 0; $i < 13; $i++) {
                $sum += $values[$i] * $w2[$i];
            }
            $r = $sum % 11;
            $d2 = ($r < 2) ? 0 : 11 - $r;

            return $d2 === (int) $raw[13];
         }

?>