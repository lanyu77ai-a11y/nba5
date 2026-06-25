<?php

/**
 * Created by liyang
 * Date: 2016-08-31 21:01
 */
class Model_Static_Parameter extends Dao_Static_Base {
    /**
     * 白名单
     */
    public function getWhiteList() {
        $result = array();
        $value = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_WHITE_LIST);
        if (!empty($value)) {
            $result = explode(":", $value); // IP白名单
        }
        return $result;
    }

    /**
     * 获得维护公告
     * @return array|null
     */
    public function getNoticeStop() {
        $value = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_NOTICE_STOP);
        if (!empty($value)) {
            $ary = explode("|", $value);
            $result["show_start_time"] = empty($ary[0]) ? 0 : $ary[0]; // 展示开始时间
            $result["show_end_time"] = empty($ary[1]) ? 0 : $ary[1]; // 展示结束时间
            $result["state"] = empty($ary[2]) ? 0 : $ary[2]; // 状态0关闭1开启
            $result["is_abnormal"] = !empty($ary[3]) && $ary[3] == 1 ? 1 : 0; // 是否异常
        } else {
            $nowTime = tt_time();
            $result = array();
            $result["show_start_time"] = $nowTime - 600;
            $result["show_end_time"] = $nowTime + 600;
            $result["state"] = 1; // 是否维护中 1处于维护状态 0非维护状态
            $result["is_abnormal"] = 1;
        }
        return $result;
    }

    /**
     * 接口用.获得维护公告
     * @return array|null
     */
    public function getFrontNoticeStop() {
        $result = $this->getNoticeStop();//大区停服
        if ($result["state"] == 1) { // 停服状态
            $now = tt_time();
            if ($now < $result["show_start_time"] || $now > $result["show_end_time"]) {
                $result["state"] = 0;
            }
        }
        return $result;
    }
}