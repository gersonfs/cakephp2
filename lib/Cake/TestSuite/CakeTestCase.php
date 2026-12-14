<?php
/**
 * CakeTestCase file
 *
 * CakePHP(tm) Tests <https://book.cakephp.org/2.0/en/development/testing.html>
 * Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the LICENSE.txt
 * Redistributions of files must retain the above copyright notice
 *
 * @copyright     Copyright (c) Cake Software Foundation, Inc. (https://cakefoundation.org)
 * @link          https://book.cakephp.org/2.0/en/development/testing.html CakePHP(tm) Tests
 * @package       Cake.TestSuite
 * @since         CakePHP(tm) v 1.2.0.4667
 * @license       https://opensource.org/licenses/mit-license.php MIT License
 */

use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Constraint\Constraint;
use PHPUnit\Framework\Constraint\IsEqual;
use PHPUnit\Framework\Exception;
use PHPUnit\Framework\MockObject\Rule\AnyInvokedCount;
use PHPUnit\Framework\MockObject\Stub\ConsecutiveCalls;
use PHPUnit\Framework\MockObject\Stub\ReturnArgument;
use PHPUnit\Framework\MockObject\Stub\ReturnCallback;
use PHPUnit\Framework\MockObject\Stub\ReturnSelf;
use PHPUnit\Framework\MockObject\Stub\ReturnStub;
use PHPUnit\Framework\MockObject\Stub\ReturnValueMap;

App::uses('CakeFixtureManager', 'TestSuite/Fixture');
App::uses('CakeTestFixture', 'TestSuite/Fixture');
App::uses('CakeRequest', 'Network');
App::uses('CakeResponse', 'Network');

/**
 * CakeTestCase class
 *
 * @package       Cake.TestSuite
 */
#[\AllowDynamicProperties]
abstract class CakeTestCase extends \PHPUnit\Framework\TestCase {


/**
 * The class responsible for managing the creation, loading and removing of fixtures
 *
 * @var CakeFixtureManager
 */
	public $fixtureManager = null;

/**
 * By default, all fixtures attached to this class will be truncated and reloaded after each test.
 * Set this to false to handle manually
 *
 * @var array
 */
	public $autoFixtures = true;

/**
 * Stub objects built by _buildMock() for classes that cannot be doubled by
 * PHPUnit. They are not registered with PHPUnit, so their expectations have to
 * be verified explicitly — see assertPostConditions().
 *
 * @var array
 */
	protected $_cakeStubObjects = array();

/**
 * Control table create/drops on each test method.
 *
 * Set this to false to avoid tables to be dropped if they already exist
 * between each test method. Tables will still be dropped at the
 * end of each test runner execution.
 *
 * @var bool
 */
	public $dropTables = true;

/**
 * Configure values to restore at end of test.
 *
 * @var array
 */
	protected $_configure = array();

/**
 * Path settings to restore at the end of the test.
 *
 * @var array
 */
	protected $_pathRestore = array();

    /*public function __destruct()
    {
		if (isset($this->fixtureManager)) {
			$this->fixtureManager->shutDown();
		}
        unset($this->fixtureManager, $this->db);
    }*/

/**
 * Runs the test case and collects the results in a TestResult object.
 * If no TestResult object is passed a new one will be created.
 * This method is run for each test method in this class
 *
 * @param \PHPUnit\Framework\TestResult $result The test result object
 * @return \PHPUnit\Framework\TestResult
 * @throws InvalidArgumentException
 */
	/*public function run(\PHPUnit\Framework\TestResult $result = null) : \PHPUnit\Framework\TestResult {
		$level = ob_get_level();

		if (!empty($this->fixtureManager)) {
			$this->fixtureManager->load($this);
		}
		$result = parent::run($result);
		if (!empty($this->fixtureManager)) {
			$this->fixtureManager->unload($this);
			unset($this->fixtureManager, $this->db);
		}

		for ($i = ob_get_level(); $i < $level; ++$i) {
			ob_start();
		}

		return $result;
	}*/

/**
 * Called when a test case method is about to start (to be overridden when needed.)
 *
 * @param string $method Test method about to get executed.
 * @return void
 */
	public function startTest($method) {
	}

	public static function assertAttributeEquals($expected, string $actualAttributeName, $actualClassOrObject, string $message = '', float $delta = 0.0, int $maxDepth = 10, bool $canonicalize = false, bool $ignoreCase = false): void
	{
		$value = self::getObjectAttributeCake($actualClassOrObject, $actualAttributeName);
		self::assertEquals($expected, $value, $message);
	}

	public static function getObjectAttributeCake($object, string $attributeName)
	{
		if (!is_object($object)) {
			throw new InvalidArgumentException('Argument #1 of ' . __METHOD__ . '() must be an object.');
		}

		$reflector = new ReflectionObject($object);

		do {
			try {
				$attribute = $reflector->getProperty($attributeName);

				if (!$attribute || $attribute->isPublic()) {
					return $object->{$attributeName};
				}

				return $attribute->getValue($object);
			} catch (ReflectionException $e) {
			}
		} while ($reflector = $reflector->getParentClass());

		throw new Exception(
			sprintf(
				'Attribute "%s" not found in object.',
				$attributeName
			)
		);
	}

/**
 * Called when a test case method has been executed (to be overridden when needed.)
 *
 * @param string $method Test method about that was executed.
 * @return void
 */
	public function endTest($method) {
	}

	public function isPHP81(): bool
	{
		return version_compare(PHP_VERSION, '8.1.0') >= 0;
	}

	public function isPHP8(): bool
	{
		return version_compare(PHP_VERSION, '8.0.0') >= 0;
	}

	public function isPHP7(): bool
	{
		return version_compare(PHP_VERSION, '8.0.0') < 0;
	}

/**
 * Replacement for PHPUnit's removed withConsecutive() matcher.
 *
 * Accepts a list of expected argument groups (one group per invocation)
 * and returns a callback compatible with willReturnCallback(). Each
 * argument may be either a literal value (compared with assertSame) or a
 * PHPUnit Constraint (evaluated with assertThat). An optional return value
 * for each invocation may be provided via the special key `__return__`.
 *
 * Example:
 * ```
 * $mock->expects($this->exactly(2))
 *     ->method('write')
 *     ->willReturnCallback($this->withConsecutive(
 *         ['foo', 1],
 *         ['bar', 2]
 *     ));
 * ```
 *
 * @param array ...$invocations Expected argument groups per invocation.
 * @return \Closure
 */
	public function withConsecutive(...$invocations) {
		$callIndex = 0;
		$test = $this;
		return function (...$args) use (&$callIndex, $invocations, $test) {
			if (!array_key_exists($callIndex, $invocations)) {
				$test->fail(sprintf('Unexpected invocation #%d with %d argument(s).', $callIndex + 1, count($args)));
			}
			$expected = $invocations[$callIndex];
			$return = null;
			if (is_array($expected) && array_key_exists('__return__', $expected)) {
				$return = $expected['__return__'];
				unset($expected['__return__']);
				$expected = array_values($expected);
			}
			foreach ($expected as $i => $value) {
				$actual = $args[$i] ?? null;
				if ($value instanceof \PHPUnit\Framework\Constraint\Constraint) {
					$test->assertThat($actual, $value, sprintf('Invocation #%d, argument #%d', $callIndex + 1, $i + 1));
				} else {
					$test->assertEquals($value, $actual, sprintf('Invocation #%d, argument #%d', $callIndex + 1, $i + 1));
				}
			}
			$callIndex++;
			return $return;
		};
	}

/**
 * Overrides SimpleTestCase::skipIf to provide a boolean return value
 *
 * @param bool $shouldSkip Whether or not the test should be skipped.
 * @param string $message The message to display.
 * @return bool
 */
	public function skipIf($shouldSkip, $message = '') {
		if ($shouldSkip) {
			$this->markTestSkipped($message);
		}
		return $shouldSkip;
	}

/**
 * PHPUnit 10 no longer promotes PHP warnings/notices to exceptions.
 * This helper registers an error handler that converts user-level
 * errors into PHPUnit\Framework\Exception, then calls the callback
 * with expectException already set, restoring the previous handler
 * at the end (even on exception).
 *
 * Useful for tests that previously relied on `@expectedException
 * PHPUnit_Framework_Error_Warning` style assertions.
 *
 * @param callable $callback The test body to execute.
 * @param int $levels Bitmask of error levels to catch (default: user warnings + notices + deprecated).
 * @return void
 */
	public function expectWarningException(callable $callback, $levels = null) {
		if ($levels === null) {
			$levels = E_USER_WARNING | E_USER_NOTICE | E_USER_DEPRECATED;
		}
		set_error_handler(static function ($errno, $errstr) {
			throw new \PHPUnit\Framework\Exception($errstr, $errno);
		}, $levels);
		try {
			$this->expectException(\PHPUnit\Framework\Exception::class);
			$callback();
		} finally {
			restore_error_handler();
		}
	}

/**
 * Backwards-compatibility helpers for stub factories removed from
 * PHPUnit\Framework\TestCase in PHPUnit 12. They return the same Stub
 * objects that PHPUnit's `->will()` still accepts.
 */
	public static function returnValue(mixed $value): ReturnStub {
		return new ReturnStub($value);
	}

	public static function returnArgument(int $argumentIndex): ReturnArgument {
		return new ReturnArgument($argumentIndex);
	}

	public static function returnCallback(callable $callback): ReturnCallback {
		return new ReturnCallback($callback);
	}

	public static function returnSelf(): ReturnSelf {
		return new ReturnSelf();
	}

	public static function returnValueMap(array $valueMap): ReturnValueMap {
		return new ReturnValueMap($valueMap);
	}

	public static function onConsecutiveCalls(...$values): ConsecutiveCalls {
		return new ConsecutiveCalls($values);
	}

/**
 * A "zero or more invocations" matcher.
 *
 * PHPUnit 13 hard-deprecates TestCase::any() and removes it in 14: as an
 * expectation it asserts nothing, so the advice is to use a plain test stub —
 * `$mock->method('x')` — instead. That advice does not carry over to the
 * doubles built on CakeStubTrait (CakeRequest, CakeResponse and subclasses),
 * which deliberately do not expose PHPUnit's `method()` shorthand: CakeRequest
 * declares a real method() of its own, which is why those classes get a
 * hand-written stub rather than a generated mock. expects() is the only way in,
 * so a matcher meaning "no invocation count expectation" is still needed.
 *
 * The underlying rule object is not deprecated — it is what `method()` uses
 * internally — only the TestCase::any() shorthand is. Passing it to expects()
 * triggers no deprecation.
 *
 * @return \PHPUnit\Framework\MockObject\Rule\AnyInvokedCount
 */
	public static function anyInvocation(): AnyInvokedCount {
		return new AnyInvokedCount();
	}

/**
 * Backwards-compatibility wrapper for getMockForAbstractClass(), removed
 * in PHPUnit 12. Uses the MockBuilder to produce a mock of the abstract
 * class with abstract methods auto-stubbed.
 */
	public function getMockForAbstractClass(
		string $originalClassName,
		array $arguments = [],
		string $mockClassName = '',
		bool $callOriginalConstructor = true,
		bool $callOriginalClone = true,
		bool $callAutoload = true,
		array $mockedMethods = []
	) {
		$builder = $this->getMockBuilder($originalClassName);
		if (!empty($arguments)) {
			$builder->setConstructorArgs($arguments);
		}
		if (!$callOriginalConstructor) {
			$builder->disableOriginalConstructor();
		}
		if (!$callOriginalClone) {
			$builder->disableOriginalClone();
		}
		if (!$callAutoload) {
			$builder->disableAutoload();
		}
		$methods = $mockedMethods;
		if (class_exists($originalClassName) || interface_exists($originalClassName)) {
			$ref = new ReflectionClass($originalClassName);
			foreach ($ref->getMethods(ReflectionMethod::IS_ABSTRACT) as $method) {
				$methods[] = $method->getName();
			}
			$methods = array_values(array_unique($methods));
		}
		$builder->onlyMethods($methods);
		if ($mockClassName !== '') {
			$builder->setMockClassName($mockClassName);
		}
		return $builder->getMock();
	}

/**
 * Setup the test case, backup the static object values so they can be restored.
 * Specifically backs up the contents of Configure and paths in App if they have
 * not already been backed up.
 *
 * @return void
 */
	protected function setUp() : void {
		parent::setUp();

		static::time(true);

		if (!isset($this->fixtureManager)) {
			$this->fixtureManager = new CakeFixtureManager();
			$this->fixtureManager->fixturize($this);
		}
		$this->fixtureManager->load($this);

		if (empty($this->_configure)) {
			$this->_configure = Configure::read();
		}
		if (empty($this->_pathRestore)) {
			$this->_pathRestore = App::paths();
		}
		if (class_exists('Router', false)) {
			Router::reload();
		}
	}

/**
 * Runs the test method and then drops mock objects that never had any
 * expectation configured.
 *
 * CakePHP's legacy `getMock()` shim is frequently used to build plain
 * stubs (objects that just need to exist or return null). PHPUnit 12.5+
 * registers every such object and, lacking an invocation rule, emits a
 * "No expectations were configured for the mock object" notice for it.
 * Dropping those rule-less objects from the registry before PHPUnit
 * verifies them suppresses the notice without changing behaviour: PHPUnit
 * never verifies rule-less mocks anyway, it only reports them.
 *
 * @param string $methodName The test method to run.
 * @param array $testArguments Arguments for the test method.
 * @return mixed The test method return value.
 */
	protected function invokeTestMethod(string $methodName, array $testArguments): mixed {
		try {
			return parent::invokeTestMethod($methodName, $testArguments);
		} finally {
			$this->_dropMockObjectsWithoutExpectations();
		}
	}

/**
 * Removes registered mock objects that have neither an invocation count
 * rule nor a parameters rule, i.e. the ones PHPUnit would only emit a
 * notice for.
 *
 * @return void
 * @throws LogicException When the installed PHPUnit keeps its mock objects
 *   somewhere this class does not know about.
 */
	protected function _dropMockObjectsWithoutExpectations() {
		list($holder, $property) = $this->_mockObjectStorage();
		$mockObjects = $property->getValue($holder);
		if (!is_array($mockObjects)) {
			throw $this->_unsupportedMockObjectStorage('the list of mock objects is not an array');
		}
		if (empty($mockObjects)) {
			return;
		}
		$kept = array();
		foreach ($mockObjects as $entry) {
			if (!is_array($entry) || !isset($entry['mockObject']) || !is_object($entry['mockObject'])) {
				throw $this->_unsupportedMockObjectStorage('an entry of the list of mock objects has an unknown shape');
			}
			$mockObject = $entry['mockObject'];
			if (!method_exists($mockObject, '__phpunit_hasInvocationCountRule')) {
				$kept[] = $entry;
				continue;
			}
			if ($mockObject->__phpunit_hasInvocationCountRule() ||
				$mockObject->__phpunit_hasParametersRule()) {
				$kept[] = $entry;
			}
		}
		$property->setValue($holder, $kept);
	}

/**
 * Finds the list where PHPUnit keeps the mock objects of the running test.
 *
 * PHPUnit offers no public way to drop a registered mock object, so this
 * reaches into its private state, which has two layouts:
 *
 * - PHPUnit 12 and 13.0 to 13.3: `TestCase::$mockObjects`.
 * - PHPUnit 13.4 and later: `TestCase::$mockObjectRegistry`, an instance of
 *   the internal `MockObjectRegistry`, which has its own `$mockObjects`.
 *
 * Both hold the same `list<array{type: string, mockObject: object}>`. Anything
 * else raises an exception instead of quietly leaving every rule-less mock in
 * place, which would bring back the PHPUnit notices on all of them.
 *
 * @return array The object that owns the list and the ReflectionProperty of it.
 * @throws LogicException When neither layout is found.
 */
	protected function _mockObjectStorage() {
		$testCase = new ReflectionClass(\PHPUnit\Framework\TestCase::class);
		if ($testCase->hasProperty('mockObjectRegistry')) {
			$registry = $testCase->getProperty('mockObjectRegistry')->getValue($this);
			if (is_object($registry) && property_exists($registry, 'mockObjects')) {
				return array($registry, new ReflectionProperty($registry, 'mockObjects'));
			}
			throw $this->_unsupportedMockObjectStorage('TestCase::$mockObjectRegistry has no $mockObjects');
		}
		if ($testCase->hasProperty('mockObjects')) {
			return array($this, $testCase->getProperty('mockObjects'));
		}
		throw $this->_unsupportedMockObjectStorage('TestCase has neither $mockObjectRegistry nor $mockObjects');
	}

/**
 * Builds the exception for a PHPUnit version whose mock object bookkeeping
 * this class cannot read.
 *
 * @param string $reason What was not found.
 * @return LogicException
 */
	protected function _unsupportedMockObjectStorage($reason) {
		return new LogicException(sprintf(
			'CakeTestCase cannot drop mock objects without expectations on PHPUnit %s (%s). ' .
			'Update CakeTestCase::_mockObjectStorage() for this PHPUnit version.',
			\PHPUnit\Runner\Version::id(),
			$reason
		));
	}

/**
 * teardown any static object changes and restore them.
 *
 * @return void
 */
	protected function tearDown() : void {
		parent::tearDown();

		if (!empty($this->fixtureManager)) {
			$this->fixtureManager->unload($this);
		}

		App::build($this->_pathRestore, App::RESET);
		if (class_exists('ClassRegistry', false)) {
			ClassRegistry::flush();
		}
		if (!empty($this->_configure)) {
			Configure::clear();
			Configure::write($this->_configure);
		}
		unset($this->_configure, $this->_pathRestore);
	}

/**
 * Timestamp frozen for the duration of one test.
 *
 * CakeTestModel::save() installs date() as the formatter for datetime columns,
 * so the value written to the database and the value a test compares it against
 * must come from the same instant. Reading the clock twice makes every such
 * comparison fail whenever a second boundary falls between the write and the
 * assertion.
 *
 * The freeze is per test rather than per run (which is what the deleted
 * CakeTestSuiteDispatcher did): it closes the same race, while keeping the value
 * within milliseconds of the real clock, so comparisons against rows written by
 * models that do not use the formatter stay valid.
 *
 * @param bool $reset Whether to re-read the clock.
 * @return int
 */
	public static function time($reset = false) {
		static $now = null;
		if ($reset || $now === null) {
			$now = time();
		}
		return $now;
	}

/**
 * Returns the date/time frozen for this test, formatted with the given format.
 *
 * @param string $format format to be used.
 * @return string
 */
	public static function date($format = 'Y-m-d H:i:s') {
		return date($format, static::time());
	}

/**
 * Asserts that two datetime strings are equal within a tolerance in seconds.
 * Avoids race conditions in tests that compare a stored timestamp with one
 * generated immediately after.
 *
 * @param string $expected Expected datetime string.
 * @param string $actual Actual datetime string.
 * @param int $toleranceSeconds Allowed delta in seconds (default 2).
 * @param string $message Optional message.
 * @return void
 */
	public static function assertDateEquals($expected, $actual, $toleranceSeconds = 2, $message = '') {
		$expectedTs = strtotime((string)$expected);
		$actualTs = strtotime((string)$actual);
		static::assertNotFalse($expectedTs, $message ?: 'Expected datetime is invalid.');
		static::assertNotFalse($actualTs, $message ?: 'Actual datetime is invalid.');
		$delta = abs($expectedTs - $actualTs);
		static::assertLessThanOrEqual(
			$toleranceSeconds,
			$delta,
			$message ?: sprintf('Datetimes %s and %s differ by more than %d seconds.', $expected, $actual, $toleranceSeconds)
		);
	}

// @codingStandardsIgnoreStart PHPUnit overrides don't match CakePHP

/**
 * Announces the start of a test.
 *
 * @return void
 */
	/*protected function assertPreConditions() : void {
		parent::assertPreConditions();
		$this->startTest($this->getName());
	}*/

/**
 * Announces the end of a test.
 *
 * @return void
 */
	/*protected function assertPostConditions(): void {
		parent::assertPostConditions();
		$this->endTest($this->getName());
	}*/

// @codingStandardsIgnoreEnd

/**
 * Verifies the expectations of stub objects built by _buildMock().
 *
 * Those stubs are hand written doubles for classes PHPUnit cannot double, so
 * they are invisible to verifyMockObjects(). PHPUnit only runs this hook when
 * the test body itself succeeded, which is the same point at which it verifies
 * its own mocks.
 *
 * @return void
 */
	protected function assertPostConditions(): void {
		parent::assertPostConditions();
		foreach ($this->_cakeStubObjects as $stub) {
			$stub->_cakeVerify();
		}
	}

/**
 * Chooses which fixtures to load for a given test
 *
 * Each parameter is a model name that corresponds to a fixture, i.e. 'Post', 'Author', etc.
 *
 * @return void
 * @see CakeTestCase::$autoFixtures
 * @throws Exception when no fixture manager is available.
 */
	public function loadFixtures() {
		if (empty($this->fixtureManager)) {
			throw new Exception(__d('cake_dev', 'No fixture manager to load the test fixture'));
		}
		$args = func_get_args();
		foreach ($args as $class) {
			$this->fixtureManager->loadSingle($class, null, $this->dropTables);
		}
	}

/**
 * Assert text equality, ignoring differences in newlines.
 * Helpful for doing cross platform tests of blocks of text.
 *
 * @param string $expected The expected value.
 * @param string $result The actual value.
 * @param string $message The message to use for failure.
 * @return bool
 */
	public function assertTextNotEquals($expected, $result, $message = '') {
		$expected = str_replace(array("\r\n", "\r"), "\n", $expected);
		$result = str_replace(array("\r\n", "\r"), "\n", $result);
		return $this->assertNotEquals($expected, $result, $message);
	}

/**
 * Assert text equality, ignoring differences in newlines.
 * Helpful for doing cross platform tests of blocks of text.
 *
 * @param string $expected The expected value.
 * @param string $result The actual value.
 * @param string $message message The message to use for failure.
 * @return bool
 */
	public function assertTextEquals($expected, $result, $message = '') {
		$expected = str_replace(array("\r\n", "\r"), "\n", $expected);
		$result = str_replace(array("\r\n", "\r"), "\n", $result);
		return $this->assertEquals($expected, $result, $message);
	}

/**
 * Asserts that a string starts with a given prefix, ignoring differences in newlines.
 * Helpful for doing cross platform tests of blocks of text.
 *
 * @param string $prefix The prefix to check for.
 * @param string $string The string to search in.
 * @param string $message The message to use for failure.
 * @return bool
 */
	public function assertTextStartsWith($prefix, $string, $message = '') {
		$prefix = str_replace(array("\r\n", "\r"), "\n", $prefix);
		$string = str_replace(array("\r\n", "\r"), "\n", $string);
		return $this->assertStringStartsWith($prefix, $string, $message);
	}

/**
 * Asserts that a string starts not with a given prefix, ignoring differences in newlines.
 * Helpful for doing cross platform tests of blocks of text.
 *
 * @param string $prefix The prefix to not find.
 * @param string $string The string to search.
 * @param string $message The message to use for failure.
 * @return bool
 */
	public function assertTextStartsNotWith($prefix, $string, $message = '') {
		$prefix = str_replace(array("\r\n", "\r"), "\n", $prefix);
		$string = str_replace(array("\r\n", "\r"), "\n", $string);
		return $this->assertStringStartsNotWith($prefix, $string, $message);
	}

/**
 * Asserts that a string ends with a given prefix, ignoring differences in newlines.
 * Helpful for doing cross platform tests of blocks of text.
 *
 * @param string $suffix The suffix to find.
 * @param string $string The string to search.
 * @param string $message The message to use for failure.
 * @return bool
 */
	public function assertTextEndsWith($suffix, $string, $message = '') {
		$suffix = str_replace(array("\r\n", "\r"), "\n", $suffix);
		$string = str_replace(array("\r\n", "\r"), "\n", $string);
		return $this->assertStringEndsWith($suffix, $string, $message);
	}

/**
 * Asserts that a string ends not with a given prefix, ignoring differences in newlines.
 * Helpful for doing cross platform tests of blocks of text.
 *
 * @param string $suffix The suffix to not find.
 * @param string $string The string to search.
 * @param string $message The message to use for failure.
 * @return bool
 */
	public function assertTextEndsNotWith($suffix, $string, $message = '') {
		$suffix = str_replace(array("\r\n", "\r"), "\n", $suffix);
		$string = str_replace(array("\r\n", "\r"), "\n", $string);
		return $this->assertStringEndsNotWith($suffix, $string, $message);
	}

/**
 * Assert that a string contains another string, ignoring differences in newlines.
 * Helpful for doing cross platform tests of blocks of text.
 *
 * @param string $needle The string to search for.
 * @param string $haystack The string to search through.
 * @param string $message The message to display on failure.
 * @param bool $ignoreCase Whether or not the search should be case-sensitive.
 * @return bool
 */
	public function assertTextContains($needle, $haystack, $message = '', $ignoreCase = false) {
		$needle = str_replace(array("\r\n", "\r"), "\n", $needle);
		$haystack = str_replace(array("\r\n", "\r"), "\n", $haystack);
		if ($ignoreCase) {
			return $this->assertStringContainsStringIgnoringCase($needle, $haystack, $message);
		}
		return $this->assertStringContainsString($needle, $haystack, $message);
	}

/**
 * Assert that a text doesn't contain another text, ignoring differences in newlines.
 * Helpful for doing cross platform tests of blocks of text.
 *
 * @param string $needle The string to search for.
 * @param string $haystack The string to search through.
 * @param string $message The message to display on failure.
 * @param bool $ignoreCase Whether or not the search should be case-sensitive.
 * @return bool
 */
	public function assertTextNotContains($needle, $haystack, $message = '', $ignoreCase = false) {
		$needle = str_replace(array("\r\n", "\r"), "\n", $needle);
		$haystack = str_replace(array("\r\n", "\r"), "\n", $haystack);
		if ($ignoreCase) {
			return $this->assertStringNotContainsStringIgnoringCase($needle, $haystack, $message);
		}
		return $this->assertStringNotContainsString($needle, $haystack, $message);
	}

/**
 * Takes an array $expected and generates a regex from it to match the provided $string.
 * Samples for $expected:
 *
 * Checks for an input tag with a name attribute (contains any non-empty value) and an id
 * attribute that contains 'my-input':
 *
 * ```
 * array('input' => array('name', 'id' => 'my-input'))
 * ```
 *
 * Checks for two p elements with some text in them:
 *
 * ```
 * array(
 *   array('p' => true),
 *   'textA',
 *   '/p',
 *   array('p' => true),
 *   'textB',
 *   '/p'
 * )
 * ```
 *
 * You can also specify a pattern expression as part of the attribute values, or the tag
 * being defined, if you prepend the value with preg: and enclose it with slashes, like so:
 *
 * ```
 * array(
 *   array('input' => array('name', 'id' => 'preg:/FieldName\d+/')),
 *   'preg:/My\s+field/'
 * )
 * ```
 *
 * Important: This function is very forgiving about whitespace and also accepts any
 * permutation of attribute order. It will also allow whitespace between specified tags.
 *
 * @param string $string An HTML/XHTML/XML string
 * @param array $expected An array, see above
 * @param string $fullDebug Whether or not more verbose output should be used.
 * @return bool
 */
	public function assertTags($string, $expected, $fullDebug = false) {
		$regex = array();
		$normalized = array();
		foreach ((array)$expected as $key => $val) {
			if (!is_numeric($key)) {
				$normalized[] = array($key => $val);
			} else {
				$normalized[] = $val;
			}
		}
		$i = 0;
		foreach ($normalized as $tags) {
			if (!is_array($tags)) {
				$tags = (string)$tags;
			}
			$i++;
			if (is_string($tags) && $tags[0] === '<') {
				$tags = array(substr($tags, 1) => array());
			} elseif (is_string($tags)) {
				$tagsTrimmed = preg_replace('/\s+/m', '', $tags);

				if (preg_match('/^\*?\//', $tags, $match) && $tagsTrimmed !== '//') {
					$prefix = array(null, null);

					if ($match[0] === '*/') {
						$prefix = array('Anything, ', '.*?');
					}
					$regex[] = array(
						sprintf('%sClose %s tag', $prefix[0], substr($tags, strlen($match[0]))),
						sprintf('%s<[\s]*\/[\s]*%s[\s]*>[\n\r]*', $prefix[1], substr($tags, strlen($match[0]))),
						$i,
					);
					continue;
				}
				if (!empty($tags) && preg_match('/^preg\:\/(.+)\/$/i', $tags, $matches)) {
					$tags = $matches[1];
					$type = 'Regex matches';
				} else {
					$tags = preg_quote($tags, '/');
					$type = 'Text equals';
				}
				$regex[] = array(
					sprintf('%s "%s"', $type, $tags),
					$tags,
					$i,
				);
				continue;
			}
			foreach ($tags as $tag => $attributes) {
				$regex[] = array(
					sprintf('Open %s tag', $tag),
					sprintf('[\s]*<%s', preg_quote($tag, '/')),
					$i,
				);
				if ($attributes === true) {
					$attributes = array();
				}
				$attrs = array();
				$explanations = array();
				$i = 1;
				foreach ($attributes as $attr => $val) {
					if (is_numeric($attr) && preg_match('/^preg\:\/(.+)\/$/i', $val, $matches)) {
						$attrs[] = $matches[1];
						$explanations[] = sprintf('Regex "%s" matches', $matches[1]);
						continue;
					} else {
						$quotes = '["\']';
						if (is_numeric($attr)) {
							$attr = $val;
							$val = '.+?';
							$explanations[] = sprintf('Attribute "%s" present', $attr);
						} elseif (!empty($val) && preg_match('/^preg\:\/(.+)\/$/i', $val, $matches)) {
							$val = str_replace(
								array('.*', '.+'),
								array('.*?', '.+?'),
								$matches[1]
							);
							$quotes = $val !== $matches[1] ? '["\']' : '["\']?';

							$explanations[] = sprintf('Attribute "%s" matches "%s"', $attr, $val);
						} else {
							$explanations[] = sprintf('Attribute "%s" == "%s"', $attr, $val);
							$val = preg_quote($val, '/');
						}
						$attrs[] = '[\s]+' . preg_quote($attr, '/') . '=' . $quotes . $val . $quotes;
					}
					$i++;
				}
				if ($attrs) {
					$regex[] = array(
						'explains' => $explanations,
						'attrs' => $attrs,
					);
				}
				$regex[] = array(
					sprintf('End %s tag', $tag),
					'[\s]*\/?[\s]*>[\n\r]*',
					$i,
				);
			}
		}
		foreach ($regex as $i => $assertion) {
			$matches = false;
			if (isset($assertion['attrs'])) {
				$string = $this->_assertAttributes($assertion, $string);
				continue;
			}

			[$description, $expressions, $itemNum] = $assertion;
			foreach ((array)$expressions as $expression) {
				if (preg_match(sprintf('/^%s/s', $expression), $string, $match)) {
					$matches = true;
					$string = substr($string, strlen($match[0]));
					break;
				}
			}
			if (!$matches) {
				$this->assertTrue(false, sprintf('Item #%d / regex #%d failed: %s', $itemNum, $i, $description));
				if ($fullDebug) {
					debug($string, true);
					debug($regex, true);
				}
				return false;
			}
		}

		$this->assertTrue(true, '%s');
		return true;
	}

/**
 * Check the attributes as part of an assertTags() check.
 *
 * @param array $assertions Assertions to run.
 * @param string $string The HTML string to check.
 * @return void
 */
	protected function _assertAttributes($assertions, $string) {
		$asserts = $assertions['attrs'];
		$explains = $assertions['explains'];
		$len = count($asserts);
		do {
			$matches = false;
			foreach ($asserts as $j => $assert) {
				if (preg_match(sprintf('/^%s/s', $assert), $string, $match)) {
					$matches = true;
					$string = substr($string, strlen($match[0]));
					array_splice($asserts, $j, 1);
					array_splice($explains, $j, 1);
					break;
				}
			}
			if ($matches === false) {
				$this->assertTrue(false, 'Attribute did not match. Was expecting ' . $explains[$j]);
			}
			$len = count($asserts);
		} while ($len > 0);
		return $string;
	}

// @codingStandardsIgnoreStart

/**
 * Compatibility wrapper function for assertEquals
 *
 * @param mixed $result
 * @param mixed $expected
 * @param string $message the text to display if the assertion is not correct
 * @deprecated 3.0.0 This is a compatibility wrapper for 1.x. It will be removed in 3.0
 * @return void
 */
	protected static function assertEqual($result, $expected, $message = '') {
		return static::assertEquals($expected, $result, $message);
	}

/**
 * Compatibility wrapper function for assertNotEquals
 *
 * @param mixed $result
 * @param mixed $expected
 * @param string $message the text to display if the assertion is not correct
 * @deprecated 3.0.0 This is a compatibility wrapper for 1.x. It will be removed in 3.0
 * @return void
 */
	protected static function assertNotEqual($result, $expected, $message = '') {
		return static::assertNotEquals($expected, $result, $message);
	}

/**
 * Compatibility wrapper function for assertRegexp
 *
 * @param mixed $pattern a regular expression
 * @param string $string the text to be matched
 * @param string $message the text to display if the assertion is not correct
 * @deprecated 3.0.0 This is a compatibility wrapper for 1.x. It will be removed in 3.0
 * @return void
 */
	protected static function assertPattern($pattern, $string, $message = '') {
		return static::assertMatchesRegularExpression($pattern, $string, $message);
	}

/**
 * Compatibility wrapper function for assertEquals
 *
 * @param mixed $actual
 * @param mixed $expected
 * @param string $message the text to display if the assertion is not correct
 * @deprecated 3.0.0 This is a compatibility wrapper for 1.x. It will be removed in 3.0
 * @return void
 */
	protected static function assertIdentical($actual, $expected, $message = '') {
		return static::assertSame($expected, $actual, $message);
	}

/**
 * Compatibility wrapper function for assertNotEquals
 *
 * @param mixed $actual
 * @param mixed $expected
 * @param string $message the text to display if the assertion is not correct
 * @deprecated 3.0.0 This is a compatibility wrapper for 1.x. It will be removed in 3.0
 * @return void
 */
	protected static function assertNotIdentical($actual, $expected, $message = '') {
		return static::assertNotSame($expected, $actual, $message);
	}

/**
 * Compatibility wrapper function for assertNotRegExp
 *
 * @param mixed $pattern a regular expression
 * @param string $string the text to be matched
 * @param string $message the text to display if the assertion is not correct
 * @deprecated 3.0.0 This is a compatibility wrapper for 1.x. It will be removed in 3.0
 * @return void
 */
	protected static function assertNoPattern($pattern, $string, $message = '') {
		return static::assertDoesNotMatchRegularExpression($pattern, $string, $message);
	}

/**
 * assert no errors
 *
 * @deprecated 3.0.0 This is a compatibility wrapper for 1.x. It will be removed in 3.0
 * @return void
 */
	protected function assertNoErrors() {
	}

	protected function setExpectedException($name = 'Exception', $message = null) {
		parent::expectException($name);
		if (is_string($message)) {
			parent::expectExceptionMessage($message);
		}
	}

/**
 * Compatibility wrapper function for assertSame
 *
 * @param mixed $first
 * @param mixed $second
 * @param string $message the text to display if the assertion is not correct
 * @deprecated 3.0.0 This is a compatibility wrapper for 1.x. It will be removed in 3.0
 * @return void
 */
	protected static function assertReference(&$first, &$second, $message = '') {
		return static::assertSame($first, $second, $message);
	}

/**
 * Compatibility wrapper for assertIsA
 *
 * @param string $object
 * @param string $type
 * @param string $message
 * @deprecated 3.0.0 This is a compatibility wrapper for 1.x. It will be removed in 3.0
 * @return void
 */
	protected static function assertIsA($object, $type, $message = '') {
		return static::assertInstanceOf($type, $object, $message);
	}

/**
 * Compatibility function to test if value is between an acceptable range
 *
 * @param mixed $result
 * @param mixed $expected
 * @param mixed $margin the rage of acceptation
 * @param string $message the text to display if the assertion is not correct
 * @return void
 */
	protected static function assertWithinMargin($result, $expected, $margin, $message = '') {
		$upper = $result + $margin;
		$lower = $result - $margin;
		return static::assertTrue((($expected <= $upper) && ($expected >= $lower)), $message);
	}

/**
 * Compatibility function for skipping.
 *
 * @param bool $condition Condition to trigger skipping
 * @param string $message Message for skip
 * @return bool
 */
	protected function skipUnless($condition, $message = '') {
		if (!$condition) {
			$this->markTestSkipped($message);
		}
		return $condition;
	}
	// @codingStandardsIgnoreEnd

/**
 * Returns a mock object for the specified class.
 *
 * @param string $originalClassName The class name of the object to be mocked.
 * @param array $methods By default, all methods of the given class are replaced
 *   with a test double that just returns NULL unless a return value is configured
 *   using will($this->returnValue()), for instance.
 *   When the second (optional) parameter is provided, only the methods whose names
 *   are in the array are replaced with a configurable test double. The behavior
 *   of the other methods is not changed. Providing NULL as the parameter means
 *   that no methods will be replaced.
 * @param array $arguments The third (optional) parameter may hold a parameter
 *   array that is passed to the original class' constructor (which is not replaced
 *   with a dummy implementation by default).
 * @param string $mockClassName The fourth (optional) parameter can be used to
 *   specify a class name for the generated test double class.
 * @param bool $callOriginalConstructor The fifth (optional) parameter can be
 *   used to disable the call to the original class' constructor.
 * @param bool $callOriginalClone The sixth (optional) parameter can be used
 *   to disable the call to the original class' clone constructor.
 * @param bool $callAutoload The seventh (optional) parameter can be used to
 *   disable __autoload() during the generation of the test double class.
 * @return object
 * @deprecated Use `getMockBuilder()` or `createMock()` in new unit tests.
 * @see https://phpunit.de/manual/current/en/test-doubles.html
 */
/**
 * Resolves a stub class for classes whose `method()` clashes with PHPUnit 12's
 * MockObject Method trait (CakeRequest, CakeResponse, subclasses thereof).
 * For the base classes themselves, returns the pre-defined Stub. For
 * subclasses, generates one on the fly that extends the user's class while
 * mixing in CakeStubTrait and the appropriate method overrides.
 *
 * @param string $originalClassName Class the test asked to mock.
 * @return string|null Stub class name, or null if no stub is needed.
 */
	protected function _resolveStubClass($originalClassName) {
		App::uses('CakeRequestStub', 'TestSuite/Stub');
		App::uses('CakeResponseStub', 'TestSuite/Stub');
		App::uses('CakeStubTrait', 'TestSuite/Stub');
		if (!class_exists($originalClassName, true)) {
			return null;
		}
		$baseStub = null;
		if (is_a($originalClassName, 'CakeRequest', true)) {
			$baseStub = 'CakeRequestStub';
		} elseif (is_a($originalClassName, 'CakeResponse', true)) {
			$baseStub = 'CakeResponseStub';
		}
		if ($baseStub === null) {
			return null;
		}
		if ($originalClassName === $baseStub || $originalClassName === substr($baseStub, 0, -4)) {
			return $baseStub;
		}
		$dynClass = $originalClassName . '_CakeStub';
		if (class_exists($dynClass, false)) {
			return $dynClass;
		}
		$baseRef = new ReflectionClass($baseStub);
		// The trait's own methods are declared in the base stub class too, but
		// they must not be mirrored: the generated override would delegate to a
		// parent that does not have them.
		$traitMethods = array();
		foreach ((new ReflectionClass('CakeStubTrait'))->getMethods() as $traitMethod) {
			$traitMethods[] = $traitMethod->getName();
		}
		$bodyParts = array("\tuse CakeStubTrait;");
		foreach ($baseRef->getMethods() as $m) {
			if ($m->getDeclaringClass()->getName() !== $baseStub) continue;
			if ($m->isStatic() || $m->isAbstract()) continue;
			$name = $m->getName();
			if (in_array($name, $traitMethods, true)) continue;
			$params = array();
			$callArgs = array();
			foreach ($m->getParameters() as $p) {
				$pName = '$' . $p->getName();
				$param = $pName;
				if ($p->isDefaultValueAvailable()) {
					$param .= ' = ' . var_export($p->getDefaultValue(), true);
				} elseif ($p->allowsNull() && !$p->isVariadic()) {
					$param .= ' = null';
				}
				$params[] = $param;
				$callArgs[] = $pName;
			}
			$visibility = $m->isProtected() ? 'protected' : 'public';
			$paramList = implode(', ', $params);
			$callList = implode(', ', $callArgs);
			$useClause = $callArgs ? ' use (' . $callList . ')' : '';
			$bodyParts[] = "\t$visibility function $name($paramList) {";
			$bodyParts[] = "\t\treturn \$this->_cakeResolve('$name', array($callList), function ()$useClause {";
			$bodyParts[] = "\t\t\treturn parent::$name($callList);";
			$bodyParts[] = "\t\t});";
			$bodyParts[] = "\t}";
		}
		$code = "class $dynClass extends $originalClassName {\n" . implode("\n", $bodyParts) . "\n}";
		eval($code);
		return $dynClass;
	}

/**
 * Generates (and caches) a subclass of `$originalClassName` that adds no-op
 * stubs for each method in `$missing` so PHPUnit 12 can mock them. Replaces
 * the removed `MockBuilder::addMethods()`.
 *
 * @param string $originalClassName Base class.
 * @param array $missing Method names absent on the base class.
 * @return string Generated subclass name.
 */
	protected function _extendWithStubMethods($originalClassName, array $missing) {
		$dyn = $originalClassName . '_Sub_' . substr(md5(implode('|', $missing)), 0, 8);
		if (class_exists($dyn, false)) {
			return $dyn;
		}
		$body = '';
		foreach ($missing as $name) {
			if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name)) continue;
			$body .= "\tpublic function $name() {}\n";
		}
		eval("class $dyn extends $originalClassName {\n$body}");
		return $dyn;
	}

	protected function _buildMock(
		$originalClassName,
		$methods = array(),
		array $arguments = array(),
		$mockClassName = '',
		$callOriginalConstructor = true,
		$callOriginalClone = true,
		$callAutoload = true
	) {
		$stubClass = $this->_resolveStubClass($originalClassName);
		if ($stubClass !== null) {
			if ($callOriginalConstructor && !empty($arguments)) {
				$refl = new ReflectionClass($stubClass);
				$stub = $refl->newInstanceArgs($arguments);
			} else {
				$stub = new $stubClass();
			}
			if (is_array($methods)) {
				$stub->_cakeSetMockedMethods($methods);
			}
			$this->_cakeStubObjects[] = $stub;
			return $stub;
		}
		if (!empty($methods) && (class_exists($originalClassName) || interface_exists($originalClassName))) {
			$ref = new ReflectionClass($originalClassName);
			$missing = array();
			foreach ($methods as $method) {
				if (!$ref->hasMethod($method)) {
					$missing[] = $method;
				}
			}
			if (!empty($missing) && !$ref->isFinal()) {
				$originalClassName = $this->_extendWithStubMethods($originalClassName, $missing);
			}
		}
		$MockBuilder = $this->getMockBuilder($originalClassName);
		if (!empty($methods)) {
			$existingMethods = array();
			if (class_exists($originalClassName) || interface_exists($originalClassName)) {
				$ref = new ReflectionClass($originalClassName);
				foreach ($methods as $method) {
					if ($ref->hasMethod($method)) {
						$existingMethods[] = $method;
					}
				}
			} else {
				$existingMethods = $methods;
			}
			if (!empty($existingMethods)) {
				$MockBuilder = $MockBuilder->onlyMethods($existingMethods);
			}
		} elseif (class_exists($originalClassName) || interface_exists($originalClassName)) {
			$ref = new ReflectionClass($originalClassName);
			$publicMethods = array();
			foreach ($ref->getMethods(ReflectionMethod::IS_PUBLIC) as $m) {
				if ($m->isConstructor() || $m->isStatic() || $m->isFinal()) continue;
				if (strpos($m->getName(), '__') === 0) continue;
				$publicMethods[] = $m->getName();
			}
			if (!empty($publicMethods)) {
				$MockBuilder = $MockBuilder->onlyMethods($publicMethods);
			}
		}
		if (!empty($arguments)) {
			$MockBuilder = $MockBuilder->setConstructorArgs($arguments);
		}
		if ($mockClassName != '') {
			$MockBuilder = $MockBuilder->setMockClassName($mockClassName);
		}
		if ($callOriginalConstructor !== true) {
			$MockBuilder = $MockBuilder->disableOriginalConstructor();
		}
		if ($callOriginalClone !== true) {
			$MockBuilder = $MockBuilder->disableOriginalClone();
		}
		if ($callAutoload !== true) {
			$MockBuilder = $MockBuilder->disableAutoload();
		}
		return $MockBuilder->getMock();
	}

/**
 * Returns a mock object for the specified class.
 *
 * @param string $originalClassName The class name of the object to be mocked.
 * @param array $methods By default, all methods of the given class are replaced
 *   with a test double that just returns NULL unless a return value is configured
 *   using will($this->returnValue()), for instance.
 *   When the second (optional) parameter is provided, only the methods whose names
 *   are in the array are replaced with a configurable test double. The behavior
 *   of the other methods is not changed. Providing NULL as the parameter means
 *   that no methods will be replaced.
 * @param array $arguments The third (optional) parameter may hold a parameter
 *   array that is passed to the original class' constructor (which is not replaced
 *   with a dummy implementation by default).
 * @param string $mockClassName The fourth (optional) parameter can be used to
 *   specify a class name for the generated test double class.
 * @param bool $callOriginalConstructor The fifth (optional) parameter can be
 *   used to disable the call to the original class' constructor.
 * @param bool $callOriginalClone The sixth (optional) parameter can be used
 *   to disable the call to the original class' clone constructor.
 * @param bool $callAutoload The seventh (optional) parameter can be used to
 *   disable __autoload() during the generation of the test double class.
 * @param bool $cloneArguments Not supported.
 * @param bool $callOriginalMethods Not supported.
 * @param string $proxyTarget Not supported.
 * @return object
 * @throws InvalidArgumentException When not supported parameters are set.
 * @deprecated Use `getMockBuilder()` or `createMock()` in new unit tests.
 * @see https://phpunit.de/manual/current/en/test-doubles.html
 */
	public function getMock(
		$originalClassName,
		$methods = array(),
		array $arguments = array(),
		$mockClassName = '',
		$callOriginalConstructor = true,
		$callOriginalClone = true,
		$callAutoload = true,
		$cloneArguments = false,
		$callOriginalMethods = false,
		$proxyTarget = null
	) {
		$phpUnitVersion = \PHPUnit\Runner\Version::id();
		if (version_compare($phpUnitVersion, '5.7.0', '<')) {
			return parent::getMock($originalClassName, $methods, $arguments,
					$mockClassName, $callOriginalConstructor, $callOriginalClone,
					$callAutoload, $cloneArguments, $callOriginalMethods, $proxyTarget);
		}
		if ($cloneArguments) {
			throw new InvalidArgumentException('$cloneArguments parameter is not supported');
		}
		if ($callOriginalMethods) {
			throw new InvalidArgumentException('$callOriginalMethods parameter is not supported');
		}
		if ($proxyTarget !== null) {
			throw new InvalidArgumentException('$proxyTarget parameter is not supported');
		}
		return $this->_buildMock(
			$originalClassName,
			$methods,
			$arguments,
			$mockClassName,
			$callOriginalConstructor,
			$callOriginalClone,
			$callAutoload
		);
	}

/**
 * Compatibility shim for PHPUnit's removed at() method.
 * Returns a matcher that matches the n-th invocation of a method.
 *
 * The index counts invocations of the whole mock, not of a single method:
 * PHPUnit asks every matcher's invocation rule about every call before it
 * checks the method name, which is the semantics the legacy matcher had.
 *
 * $expectedArgs replaces the `->with(...)` that used to follow this matcher.
 * PHPUnit 13 allows only one with() configuration per doubled method, so
 * sequencing several indexed expectations over the same method — the whole
 * point of at() — now raises MethodParametersAlreadyConfiguredForAnotherMatcher.
 * Checking the arguments from inside the matcher keeps the per-call assertions
 * without registering a second parameters rule. The check runs in invokedDo(),
 * which PHPUnit only reaches once the method name matched too; matches() alone
 * also fires for calls to other methods of the same mock.
 *
 * @param int $index The invocation index to match.
 * @param array $expectedArgs Values or Constraints to match the call's
 *   arguments against, positionally. Null skips argument checking.
 * @return \PHPUnit\Framework\MockObject\Rule\InvocationOrder
 */
	public static function at($index, ?array $expectedArgs = null) {
		return new class($index, $expectedArgs) extends \PHPUnit\Framework\MockObject\Rule\InvocationOrder {
			private int $_index;
			private ?array $_expectedArgs;
			private int $_currentIndex = -1;

			public function __construct(int $index, ?array $expectedArgs) {
				$this->_index = $index;
				$this->_expectedArgs = $expectedArgs;
			}

			public function index(): int {
				return $this->_index;
			}

			/**
			 * The doubles built on CakeStubTrait never reach invokedDo():
			 * CakeStubTrait intercepts the call itself and verifies the
			 * expectations afterwards. CakeStubBuilder reads the expectation
			 * through here so those argument checks are not lost.
			 */
			public function expectedArgs(): ?array {
				return $this->_expectedArgs;
			}

			public function toString(): string {
				return 'invoked at sequence index ' . $this->_index;
			}

			public function matches(\PHPUnit\Framework\MockObject\Invocation $invocation): bool {
				$this->_currentIndex++;
				return $this->_currentIndex === $this->_index;
			}

			protected function invokedDo(\PHPUnit\Framework\MockObject\Invocation $invocation): void {
				if ($this->_expectedArgs === null) {
					return;
				}
				$actual = $invocation->parameters();
				foreach ($this->_expectedArgs as $position => $expected) {
					$constraint = $expected instanceof Constraint ? $expected : new IsEqual($expected);
					Assert::assertThat($actual[$position] ?? null, $constraint, sprintf(
						'Argument %d of the call to %s() at sequence index %d',
						$position,
						$invocation->methodName(),
						$this->_index
					));
				}
			}

			public function verify(): void {
				if ($this->_currentIndex < $this->_index) {
					throw new \PHPUnit\Framework\ExpectationFailedException(
						'The expected invocation at index ' . $this->_index . ' was never matched.'
					);
				}
			}
		};
	}

/**
 * Mock a model, maintain fixtures and table association
 *
 * @param string $model The model to get a mock for.
 * @param mixed $methods The list of methods to mock
 * @param array $config The config data for the mock's constructor.
 * @throws MissingModelException
 * @return Model
 */
	public function getMockForModel($model, $methods = array(), $config = array()) {
		$defaults = ClassRegistry::config('Model');
		unset($defaults['ds']);

		[$plugin, $name] = pluginSplit($model, true);
		App::uses($name, $plugin . 'Model');

		$config = array_merge($defaults, (array)$config, array('name' => $name));

		if (!class_exists($name)) {
			throw new MissingModelException(array($model));
		}
		$mock = $this->getMock($name, $methods, array($config));

		$availableDs = array_keys(ConnectionManager::enumConnectionObjects());

		if ($mock->useDbConfig !== 'test' && in_array('test_' . $mock->useDbConfig, $availableDs)) {
			$mock->useDbConfig = 'test_' . $mock->useDbConfig;
			$mock->setDataSource($mock->useDbConfig);
		} else {
			$mock->useDbConfig = 'test';
			$mock->setDataSource('test');
		}

		ClassRegistry::removeObject($name);
		ClassRegistry::addObject($name, $mock);
		return $mock;
	}

}
