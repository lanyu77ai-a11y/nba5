<?php
/**
 * Created by PhpStorm.
 * User: jizhengnan
 * Date: 2016/7/19
 */
class Model_Platform_Abstract extends Model_Base {
    //登录渠道
    protected $_source;

    //校验参数
    protected $_params = array();

    /**
     * 人民币兑换比率
     * @var int
     */
    protected $RMB_ratio = 10;

    /**
     * 指定渠道人民币兑换比例
     * @var array
     */
    protected $sourceRmbRatio = array(
        'hupu' => 1,
        'sportsqq' => 1,
    );

    public function __construct(){
        parent::__construct();
    }

    public function setParams(array $params){
        $this->_source = $params['source'];
        $this->_params = $params;
    }

    /**
     * 用戶登录
     * @param $params
     * @return mixed
     */
    public function getUserInfo($params) {
        // 创建平台模型实例
        /** @var Model_Platform_Tzpt $platform */
        $platform = M('Platform_Tzpt');
        $platform->checkParams($params);

        // 设置参数
        $platform->setParams($params);

        /** 验证并获取第三方用户信息 **/
        $thirdUser = $platform->getThirdUser();
        $result = M('User_Player')->getThirdUser($thirdUser);
        return $result;
    }

    /**
     * 是否支付成功
     * @return bool
     */
    public function isPayOk() {
        return false;
    }

    /**
     * 获取RMB汇率
     * @return int
     */
    public function getRMBRatio($source) {
        if(isset($this->sourceRmbRatio[$source])){
            return $this->sourceRmbRatio[$source];
        }
        return $this->RMB_ratio;
    }

}
