<?php
class Model_Static_Shop extends Dao_Static_Shop {

    /**
     * 随机
     * @param array $weightConfig
     * @param array $all 所有
     * @param array $common 仅普通
     * @param int $lucky 玩家手气(地址传值，调用结束后成为玩家最新手气值)
     * @return int 选中的掉落明细配置信息
     */
    private function _roll($weightConfig, $all, $common, $lucky) {
        $result = -1;
        $bingoType = (int)$weightConfig["bingo_type"]; // 配置手气类型 0无 1重置 2不重置
        $debingo = (int)$weightConfig["debingo"]; // 配置反手气值

        if ($bingoType > 0 && $debingo > 0 && ($lucky + 1) <= $debingo) { // 仅普通
            $roll = $common;
        }
        else { // 全部
            $roll = $all;
        }
        if (empty($roll)) {
            $roll = $all;
        }
        // 随机抽奖
        if (!empty($roll)) {
            $result = tt_random_by_weight($roll, 1);
        }
        return $result;
    }

    /**
     * 随机
     * @param array $weightConfig 手气值配置
     * @param $list
     * @param $count
     * @param $level
     * @param int $lucky 重置型时抽中稀有置-1，其它不变
     * @return array
     */
    public function roll($weightConfig, $list, $count, $level, &$lucky) {
        if($count <= 0){
            return array_column($list, 'id');
        }
        $rollCount = $count;
        $result = $rare = $common = $all = array();
        foreach ($list as $k => $v) {
            $addWeight = ($level - ($v["need_level"]??0)) * $v["add_weight"]??0;
            if ($addWeight < 0) {
                $addWeight = 0;
            }
            if (empty($v["is_rare"])) {
                if ($v["weight"] > 0) {
                    $all[$k] = $v["weight"]; // 所有
                    $common[$k] = $v["weight"]; // 仅普通
                }
            }
            else {
                if ($v["weight"] > 0) {
                    $all[$k] = $v["weight"] + $addWeight; // 所有
                }
                if ($v["rare_weight"] > 0) {
                    $rare[$k] = $v["rare_weight"]??0; // 仅稀有
                }
            }
        }
        while ($rollCount > 0) {
            $chosen = $this->_roll($weightConfig, $all, $common, $lucky);
            if ($chosen < 0) {
                break;
            }
            if (isset($rare[$chosen]) && $weightConfig["bingo_type"] == 1) { // 重置型抽中稀有手气值置0
                $lucky = -1;
            }
            $result[(100000 + $list[$chosen]["sort"]) . "_" . (1000000000 + $list[$chosen]["id"])]
                = $list[$chosen]["id"];
            unset($all[$chosen]);
            unset($common[$chosen]);
            unset($rare[$chosen]);
            --$rollCount;
        }
        ksort($result);
        return array_values($result);
    }

}
