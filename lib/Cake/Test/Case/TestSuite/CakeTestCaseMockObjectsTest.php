<?php
/**
 * CakeTestCaseMockObjectsTest file
 *
 * Tests how CakeTestCase hides PHPUnit's "No expectations were configured for
 * the mock object" notice for the legacy getMock() doubles.
 *
 * CakePHP : Rapid Development Framework (https://cakephp.org)
 * Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @copyright     Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 * @link          https://cakephp.org CakePHP Project
 * @package       Cake.Test.Case.TestSuite
 * @license       https://opensource.org/licenses/mit-license.php MIT License
 */

App::uses('Folder', 'Utility');

/**
 * CakeTestCaseMockObjectsTest class
 *
 * @package       Cake.Test.Case.TestSuite
 */
class CakeTestCaseMockObjectsTest extends CakeTestCase {

/**
 * Message PHPUnit emits for a mock object that was never given an expectation.
 *
 * @var string
 */
	protected $_noticeMessage = 'No expectations were configured for the mock object';

/**
 * A mock without an expectation is dropped from PHPUnit's bookkeeping, one
 * with an expectation stays so PHPUnit verifies it.
 *
 * The list is read back from where the shim found it, and both doubles must
 * be in it before the shim runs: a shim looking at a list PHPUnit no longer
 * fills would fail the first assertion instead of doing nothing unnoticed.
 *
 * @return void
 */
	public function testDropsOnlyMockObjectsWithoutExpectations() {
		$idle = $this->getMock('ArrayObject', array('count'));
		$expected = $this->getMock('ArrayObject', array('count'));
		$expected->expects($this->never())->method('count');

		list($holder, $property) = $this->_mockObjectStorage();
		$this->assertCount(2, $property->getValue($holder));

		$this->_dropMockObjectsWithoutExpectations();

		$remaining = $property->getValue($holder);
		$this->assertCount(1, $remaining);
		$this->assertSame($expected, $remaining[0]['mockObject']);
		$this->assertNotSame($idle, $remaining[0]['mockObject']);
	}

/**
 * A list PHPUnit keeps in a shape this class does not know must fail the
 * test, not be skipped.
 *
 * @return void
 */
	public function testUnknownMockObjectListFailsLoudly() {
		$test = new class('testNothing') extends CakeTestCase {

			protected function _mockObjectStorage() {
				$holder = new class {

					public $mockObjects = array(array('type' => 'stdClass', 'mockObject' => 'not an object'));
				};
				return array($holder, new ReflectionProperty($holder, 'mockObjects'));
			}

			public function drop() {
				$this->_dropMockObjectsWithoutExpectations();
			}

			public function testNothing() {
			}
		};

		$this->expectException(LogicException::class);
		$this->expectExceptionMessage('CakeTestCase cannot drop mock objects without expectations on PHPUnit ' . \PHPUnit\Runner\Version::id());
		$test->drop();
	}

/**
 * The reason all this exists: a test that only builds doubles must not make
 * PHPUnit emit its notice. It runs a real PHPUnit process, because the notice
 * is raised by the runner after the test method returns and cannot be seen
 * from inside the test. failOnPhpunitNotice turns it into a failing exit code.
 *
 * @return void
 */
	public function testNoNoticeForMockObjectsWithoutExpectations() {
		$result = $this->_runPhpunit('CakeTestCase', '
			public function testDoublesWithoutExpectations() {
				$this->getMock("stdClass");
				$this->getMock("ArrayObject", array("count"));
				$this->assertTrue(true);
			}

			public function testDoubleWithAnExpectationThatIsMet() {
				$mock = $this->getMock("ArrayObject", array("count"));
				$mock->expects($this->once())->method("count")->willReturn(3);
				$this->assertSame(3, $mock->count());
			}
		');

		$this->assertStringNotContainsString($this->_noticeMessage, $result['output']);
		$this->assertSame(0, $result['status'], $result['output']);
		$this->assertStringContainsString('OK (2 tests', $result['output']);
	}

/**
 * Control for the test above: with the installed PHPUnit a plain TestCase
 * does get the notice and the run does fail. Without it the test above could
 * pass only because the child process never reported anything.
 *
 * @return void
 */
	public function testPhpunitReportsMockObjectsWithoutExpectationsWithoutTheShim() {
		if (version_compare(\PHPUnit\Runner\Version::id(), '12.5.0', '<')) {
			$this->markTestSkipped('PHPUnit only reports mock objects without expectations from 12.5.');
		}

		$result = $this->_runPhpunit('\PHPUnit\Framework\TestCase', '
			public function testDoubleWithoutExpectations() {
				$this->getMockBuilder("stdClass")->getMock();
				$this->assertTrue(true);
			}
		');

		$this->assertStringContainsString($this->_noticeMessage, $result['output']);
		$this->assertNotSame(0, $result['status']);
	}

/**
 * Dropping the mocks without expectations must not hide the ones that do have
 * them: an expectation that is not met still fails the test.
 *
 * @return void
 */
	public function testExpectationsOfMockObjectsAreStillVerified() {
		$result = $this->_runPhpunit('CakeTestCase', '
			public function testDoubleWithAnExpectationThatIsNotMet() {
				$mock = $this->getMock("ArrayObject", array("count"));
				$mock->expects($this->once())->method("count");
			}
		');

		$this->assertNotSame(0, $result['status']);
		$this->assertStringContainsString('FAILURES!', $result['output']);
		$this->assertStringNotContainsString($this->_noticeMessage, $result['output']);
	}

/**
 * Runs a test class in a PHPUnit process of its own, with the notices of
 * PHPUnit itself failing the run.
 *
 * @param string $parentClass Class the test extends.
 * @param string $methods Source of the test methods.
 * @return array Keys `status` (exit code) and `output`.
 */
	protected function _runPhpunit($parentClass, $methods) {
		$directory = sys_get_temp_dir() . DS . 'cake_mock_objects_' . bin2hex(random_bytes(6));
		mkdir($directory);

		try {
			$file = $directory . DS . 'MockObjectsFixtureTest.php';
			file_put_contents($file, "<?php\nclass MockObjectsFixtureTest extends $parentClass {\n$methods\n}\n");

			$bootstrap = htmlspecialchars(CAKE . 'Test' . DS . 'autoload.php', ENT_XML1);
			$config = $directory . DS . 'phpunit.xml';
			file_put_contents($config, '<?xml version="1.0" encoding="UTF-8"?>' . "\n" .
				'<phpunit bootstrap="' . $bootstrap . '" failOnPhpunitNotice="true" displayDetailsOnPhpunitNotices="true"/>' . "\n");

			$phpunit = dirname((new ReflectionClass(\PHPUnit\Framework\TestCase::class))->getFileName(), 3) . DS . 'phpunit';
			$command = array(PHP_BINARY, $phpunit, '--colors=never', '--configuration', $config, $file);

			$process = proc_open($command, array(1 => array('pipe', 'w'), 2 => array('redirect', 1)), $pipes, ROOT);
			$this->assertIsResource($process);
			$output = stream_get_contents($pipes[1]);
			fclose($pipes[1]);
			$status = proc_close($process);

			return compact('status', 'output');
		} finally {
			$folder = new Folder($directory);
			$folder->delete();
		}
	}

}
