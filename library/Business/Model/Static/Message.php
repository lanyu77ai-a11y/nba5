<?php

class Model_Static_Message extends Dao_Static_Message {
    
    /**
     * [addMessage 添加消息]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $data [description]
     */
    public function addMessage($data){
        return $this->insert($data);
    }

    
}
