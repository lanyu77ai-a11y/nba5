<?php
class Model_Center_Fight extends Model_Center_Base {
    /**
     * 跨服战斗
     * @param int $fightType
     * @param int $fightStage
     * @param array $params
     * @return string
     */
    public function fight(int $fightType, int $fightStage, array $params) {
        return $this->send("/api/fight", [
            'fight_type' => $fightType,
            'fight_stage' => $fightStage,
            'params' => json_encode($params),
        ]);
    }

    /**
     * 跨服战报
     * @param int $reportId
     * @return mixed|null
     */
    public function fightReport(int $reportId) {
        return $this->send("/api/fightReport", [
            'report_id' => $reportId,
        ]);
    }
}