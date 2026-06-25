<?php
class Model_Center_Arena extends Model_Center_Base {

    /**
     * @desc 热门战斗
     * @param $bigServerId
     * @param $playerId
     * @param $challengedBigServerId
     * @param $challengedPlayerId
     * @param $type
     * @param $period
     * @param $periodIndex
     * @return mixed|null
     */
    public function popularFight($bigServerId, $playerId, $challengedBigServerId, $challengedPlayerId, $type ,$period, $periodIndex) {
        return $this->send("/arena/popularFight", [
            'big_server_id'            => $bigServerId,
            'player_id'                => $playerId,
            'challenged_big_server_id' => $challengedBigServerId,
            'challenged_player_id'     => $challengedPlayerId,
            'type'                     => $type,
            'batch_no'                 => $period,
            'period_index'             => $periodIndex
        ]);
    }

    public function arenaPveFight($period, $periodIndex, $bigServerId, $playerId, $arenaId) {
        return $this->send("/arena/arenaFight", [
            'big_server_id'            => $bigServerId,
            'player_id'                => $playerId,
            'batch_no'                 => $period,
            'period_index'             => $periodIndex,
            'arena_id' => $arenaId,
        ]);
    }
}