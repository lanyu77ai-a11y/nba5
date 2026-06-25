<?php

/**
 * Class Static_CrossResetData
 */
class Static_CrossResetData {

    /**
     * @param $roomId
     * @throws Exception
     */
    public static function fantasyRoom($roomId) {
        Static_Data::$reset = true;
        Static_CrossData::getFantasyRoomInfo($roomId);
        Static_Data::$reset = false;
        Static_ResetData::resetCache();
    }

    /**
     * 关闭房间(GM调用)
     * @param $roomId
     * @return void
     * @throws Exception
     */
    public static function fantasyCloseRoom($roomId) {
        $room = Static_CrossData::getFantasyRoomInfo($roomId);
        M('User_FantasyRoom')->closeRoom($room, tt_time());
    }

    /**
     * @param $season
     * @param $memberId
     * @param $matchId
     * @param $teamId
     * @throws Exception
     */
    public static function fantasyMemberMatchInfo($season, $memberId, $matchId, $teamId) {
        Static_Data::$reset = true;
        Static_CrossData::getFantasyMemberMatchInfo($memberId, $matchId);
        Static_CrossData::getFantasyMemberLastTenMatchs($memberId, $season);
        Static_CrossData::getFantasyMemberNextMatch($memberId, $season);
        Static_CrossData::getFantasyMemberNextMatchList($memberId, $season);
        Static_CrossData::getFantasyMemberLastMatchInfo($season, $memberId, $teamId);
        Static_CrossData::getFantasyMemberMatch($memberId, $season);
        Static_CrossData::getFantasyMemberSeasonInfo($memberId, $season);
        Static_Data::$reset = false;
        Static_ResetData::resetCache();
    }

    /**
     * @param $matchId
     * @throws Exception
     */
    public static function fantasyMatch($matchId) {
        Static_Data::$reset = true;
        Static_CrossData::getFantasyMatchInfo($matchId);
        Static_Data::$reset = false;
        Static_ResetData::resetCache();
    }

    /**
     * @param $memberId
     * @throws Exception
     */
    public static function fantasyMemberExtraInfo($memberId) {
        Static_Data::$reset = true;
        Static_CrossData::getFantasyMemberExtraInfo($memberId);
        Static_Data::$reset = false;
        Static_ResetData::resetCache();
    }
}