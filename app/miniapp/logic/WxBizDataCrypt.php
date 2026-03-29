<?php

namespace app\miniapp\logic;
// app/common/lib/wxBizDataCrypt.php
class WxBizDataCrypt
{
    private $appid;
    private $sessionKey;

    public function __construct($appid, $sessionKey)
    {
        $this->appid = $appid;
        $this->sessionKey = $sessionKey;
    }

    public function decryptData($encryptedData, $iv, &$data)
    {
        if (strlen($this->sessionKey) != 24) {
            return -41001; // 非法session_key
        }

        $aesKey = base64_decode($this->sessionKey);
        if (strlen($iv) != 24) {
            return -41002; // 非法初始向量
        }

        $aesIV = base64_decode($iv);
        $aesCipher = base64_decode($encryptedData);
        $result = openssl_decrypt($aesCipher, "AES-128-CBC", $aesKey, 1, $aesIV);
        $dataObj = json_decode($result);

        if ($dataObj == NULL) {
            return -41003; // 解密失败
        }

        if ($dataObj->watermark->appid != $this->appid) {
            return -41004; // 水印校验失败
        }

        $data = $result;
        return 0;
    }
}