<?php

/**
 * 数据生成器
 */
class SeederController extends Parent_Controller_CliCommon
{

    public function generateLadderNpcAction()
    {
        M('User_Ladder')->generateLadderNpc();
    }
}
