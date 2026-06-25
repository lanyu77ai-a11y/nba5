<?php

/**
 * 奖励模型
 */
class Model_User_Reward extends Model_User_Base
{
    /**
     * 根据奖励详情ID获取奖励信息列表
     *
     * @param string|array $rewardDetailIds 逗号分隔的奖励详情ID字符串或数组
     * @param bool $isPreview 是否仅返回去重的资源类型列表（预览模式）
     * @return array 奖励信息数组或资源类型列表
     */
    public function getRewardsByRewardDetailId($rewardDetailIds = "", $isPreview = false)
    {
        if (!empty($rewardDetailIds) && is_string($rewardDetailIds)) {
            $rewardDetailIds = explode(',', $rewardDetailIds);
        }

        $rewards = [];
        $previewTypes = [];
        foreach ($rewardDetailIds as $rewardDetailId) {
            $rewardDetail = Static_Data::getRewardDetailInfo($rewardDetailId);
            if (!empty($rewardDetail)) {
                $viewRewards = tt_get_view_rewards($rewardDetail['awards']);
                if ($isPreview) {
                    foreach ($viewRewards as $item) {
                        $key = $item['award_type'] . '_' . $item['award_type_id'];
                        if (!isset($previewTypes[$key])) {
                            $previewTypes[$key] = [
                                'award_type' => $item['award_type'],
                                'award_type_id' => $item['award_type_id'],
                                'award_num' => 0,
                            ];
                        }
                        $previewTypes[$key]['award_num'] += (int)$item['award_num'];
                    }
                } else {
                    $rewards = array_merge($rewards, $viewRewards);
                }
            }
        }
        return $isPreview ? array_values($previewTypes) : $rewards;
    }
}
