<?php

namespace app\controller;

use app\model\Department;
use app\model\SchoolClass;
use app\model\Student;
use app\service\AuthService;
use think\Request;

/**
 * 学生分布控制器：按 院系 → 班级 → 学生 分层浏览
 */
class HierarchyController
{
    /**
     * 学生分布页
     */
    public function index()
    {
        return view('hierarchy/index', [
            'title' => '学生管理系统 - 学生分布',
            'role'  => AuthService::primaryRole(),
        ]);
    }

    /**
     * 院系汇总：班级数与学生数
     */
    public function departments()
    {
        $depts = Department::order('id', 'asc')->select();

        $data = [];
        foreach ($depts as $dept) {
            $classIds = SchoolClass::where('department_id', $dept->id)->column('id');
            $data[] = [
                'id'            => $dept->id,
                'name'          => $dept->name,
                'code'          => $dept->code,
                'leader'        => $dept->leader,
                'class_count'   => count($classIds),
                'student_count' => $classIds ? Student::whereIn('class_id', $classIds)->count() : 0,
            ];
        }

        return json(['code' => 0, 'count' => count($data), 'data' => $data]);
    }

    /**
     * 班级汇总：可按院系筛选；不传院系时返回全部班级（辅导员视图）
     */
    public function classes(Request $request)
    {
        $departmentId = (int) $request->param('department_id', 0);

        $query = SchoolClass::order('id', 'asc');
        if ($departmentId > 0) {
            $query->where('department_id', $departmentId);
        }
        $classes = $query->select();

        $deptMap = Department::column('name', 'id');

        $data = [];
        foreach ($classes as $class) {
            $data[] = [
                'id'              => $class->id,
                'name'            => $class->name,
                'grade'           => $class->grade,
                'head_teacher'    => $class->head_teacher,
                'department_id'   => $class->department_id,
                'department_name' => $deptMap[$class->department_id] ?? '未设置',
                'student_count'   => Student::where('class_id', $class->id)->count(),
            ];
        }

        return json(['code' => 0, 'count' => count($data), 'data' => $data]);
    }
}
