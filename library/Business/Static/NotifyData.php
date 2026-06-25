<?php
/**
 * 静态数据修改通知游戏客户端(广播)
 * Class Static_NotifyData
 */
class Static_NotifyData {
    /**
     * 静态数据差异
     */
    public static function card($id) {
        $cardInfo = Static_DbData::getCardInfo($id);
        return self::api('card', array($id => $cardInfo));
    }

    /**
     * @param int $dataType
     * @param array $data
     * @return string
     */
    private static function api(int $dataType, array $data) {
        return tt_api_post_notify("1", Constant_Param::SOCKET_STATIC_DATA, array($dataType => $data));
    }
}