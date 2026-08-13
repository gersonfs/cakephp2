<?php
App::uses('CakeRequest', 'Network');
App::uses('CakeStubTrait', 'TestSuite/Stub');

class CakeRequestStub extends CakeRequest {
	use CakeStubTrait;

	public function _readInput() {
		return $this->_cakeResolve('_readInput', array(), function () {
			return parent::_readInput();
		});
	}

	public function referer($base = false) {
		return $this->_cakeResolve('referer', array($base), function () use ($base) {
			return parent::referer($base);
		});
	}

	public function is($type) {
		$args = func_get_args();
		return $this->_cakeResolve('is', $args, function () use ($args) {
			return parent::is(...$args);
		});
	}

	public function here($base = true) {
		return $this->_cakeResolve('here', array($base), function () use ($base) {
			return parent::here($base);
		});
	}

	public function accepts($type = null) {
		return $this->_cakeResolve('accepts', array($type), function () use ($type) {
			return parent::accepts($type);
		});
	}

	public function parseAccept() {
		return $this->_cakeResolve('parseAccept', array(), function () {
			return parent::parseAccept();
		});
	}

	public function clientIp($safe = true) {
		return $this->_cakeResolve('clientIp', array($safe), function () use ($safe) {
			return parent::clientIp($safe);
		});
	}

}
