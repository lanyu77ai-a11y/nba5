<?php
// GENERATED CODE -- DO NOT EDIT!

// Original file comments:
// 指定的当前proto语法的版本
namespace Pb;

/**
 * 定义服务
 */
class GreeterClient extends \Grpc\BaseStub {

    /**
     * @param string $hostname hostname
     * @param array $opts channel options
     * @param \Grpc\Channel $channel (optional) re-use channel object
     */
    public function __construct($hostname, $opts, $channel = null) {
        parent::__construct($hostname, $opts, $channel);
    }

    /**
     * 请求战斗
     * @param \Pb\FightRequest $argument input argument
     * @param array $metadata metadata
     * @param array $options call options
     * @return \Grpc\UnaryCall
     */
    public function FightGreeter(\Pb\FightRequest $argument,
      $metadata = [], $options = []) {
        return $this->_simpleRequest('/pb.Greeter/FightGreeter',
        $argument,
        ['\Pb\FightResponse', 'decode'],
        $metadata, $options);
    }

    /**
     * @param \Pb\FightRequest $argument input argument
     * @param array $metadata metadata
     * @param array $options call options
     * @return \Grpc\UnaryCall
     */
    public function FightChannelGreeter(\Pb\FightRequest $argument,
      $metadata = [], $options = []) {
        return $this->_simpleRequest('/pb.Greeter/FightChannelGreeter',
        $argument,
        ['\Pb\FightResponse', 'decode'],
        $metadata, $options);
    }

}
