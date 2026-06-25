<?php
//卡牌出租
class Model_Merge_Lease extends Model_Merge_Base {
    //合服逻辑
    public function exec($fromServerIds, $serverId) {
        foreach ($fromServerIds as $fromServerId){
            $serverMarketList = Redis('Lease')->getCardsMarketList(Model_User_Lease::MARKET_TYPE_SERVER, $fromServerId, 0, -1, true);
            if(!empty($serverMarketList)){
                foreach ($serverMarketList as $leaseId =>$endTime){
                    //加进新服市场列表
                    Redis('Lease')->addCardsMarketList(Model_User_Lease::MARKET_TYPE_SERVER, $serverId, $leaseId, $endTime);
                    Redis()->commitMulti();
                }
            }
            $serverReturnList = Redis('Lease')->getAllCardsLeaseTransfer(Model_User_Lease::MARKET_TYPE_SERVER, $fromServerId, 0, -1, true);
            if(!empty($serverReturnList)){
                foreach ($serverReturnList as $returnLeaseId =>$returnTime){
                    //加进新服待归队列表
                    Redis('Lease')->addCardsLeaseTransferList(Model_User_Lease::MARKET_TYPE_SERVER, $serverId, $returnLeaseId, $returnTime);
                    Redis()->commitMulti();
                }
            }
        }
        Redis()->commitMulti();
        return true;
    }

}
