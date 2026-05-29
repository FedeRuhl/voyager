<?php

namespace TCG\Voyager\Tests\Unit\Actions;

use TCG\Voyager\Actions\AbstractAction;
use TCG\Voyager\Facades\Voyager;
use TCG\Voyager\Tests\TestCase;

class AbstractActionTestDouble extends AbstractAction
{
    public function getTitle()
    {
    }

    public function getIcon()
    {
    }

    public function getPolicy()
    {
    }

    public function getDefaultRoute()
    {
    }
}

class AbstractActionTest extends TestCase
{
    /**
     * The users DataType instance.
     *
     * @var \TCG\Voyager\Models\DataType
     */
    protected $userDataType;

    /**
     * A dummy user instance.
     *
     * @var \TCG\Voyager\Models\User
     */
    protected $user;

    public function setUp(): void
    {
        parent::setUp();

        $role = \TCG\Voyager\Models\Role::create(['name' => 'test_role', 'display_name' => 'Test Role']);
        $this->userDataType = Voyager::model('DataType')->where('name', 'users')->first();
        $this->user = \TCG\Voyager\Models\User::factory()->create();
    }

    /**
     * This test checks that `getRoute` method calls the `getDefaultRoute`
     * method if the given key is empty.
     */
    public function testGetRouteWithEmptyKey()
    {
        $action = new class($this->userDataType, $this->user) extends AbstractActionTestDouble {
            public function getDefaultRoute()
            {
                return true;
            }
        };

        $this->assertTrue($action->getRoute($this->userDataType->name));
    }

    /**
     * This test checks that `getRoute` method calls the expected method when a
     * key is given.
     */
    public function testGetRouteWithCustomKey()
    {
        $action = new class($this->userDataType, $this->user) extends AbstractActionTestDouble {
            public function getCustomRoute()
            {
                return true;
            }
        };

        $this->assertTrue($action->getRoute('custom'));
    }

    /**
     * This test checks that `getAttributes` method will give us the expected
     * output.
     */
    public function testConvertAttributesToHtml()
    {
        $action = new class($this->userDataType, $this->user) extends AbstractActionTestDouble {
            public function getAttributes()
            {
                return [
                    'class'   => 'class1 class2',
                    'data-id' => 5,
                    'id'      => 'delete-5',
                ];
            }
        };

        $this->assertEquals('class="class1 class2" data-id="5" id="delete-5"', $action->convertAttributesToHtml());
    }

    /**
     * This test checks that `shouldActionDisplayOnDataType` method returns true
     * if the action should be displayed for every data type.
     */
    public function testShouldActionDisplayOnDataTypeWithDefaultDataType()
    {
        $action = new class($this->userDataType, $this->user) extends AbstractActionTestDouble {
        };

        $this->assertTrue($action->shouldActionDisplayOnDataType());
    }

    /**
     * This test checks that `shouldActionDisplayOnDataType` method returns true
     * if the action should only be displayed for a specific data type.
     */
    public function testTrueIsReturnedIfDataTypeMatchesTheOneWhereTheActionWasCreatedFor()
    {
        $userDataType = $this->userDataType;

        $action = new class($userDataType, $this->user) extends AbstractActionTestDouble {
            public function getDataType()
            {
                return $this->dataType->name;
            }
        };

        $this->assertTrue($action->shouldActionDisplayOnDataType());
    }

    /**
     * This test checks that `shouldActionDisplayOnDataType` method returns false
     * if the action should only be displayed for a specific data type.
     */
    public function testFalseIsReturnedIfDataTypeDoesNotMatchesTheOneWhereTheActionWasCreatedFor()
    {
        $action = new class($this->userDataType, $this->user) extends AbstractActionTestDouble {
            public function getDataType()
            {
                return 'not users';
            }
        };

        $this->assertFalse($action->shouldActionDisplayOnDataType());
    }
}
