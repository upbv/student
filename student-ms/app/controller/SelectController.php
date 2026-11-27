<?php

namespace app\controller;

use app\model\Course;
use app\model\SchoolClass;
use app\model\SelectCourse;
use app\model\Student;
use app\model\Teacher;
use think\Request;

/**
 * 选课管理控制器
 */
class SelectController
{
    /**
     * 选课管理页
     */
    public function index()
    {
        $classes = SchoolClass::order('id', 'asc')->select();

        return view('select/index', [
            'title'        => '学生管理系统 - 选课管理',
            'courses'      => Course::where('status', 1)->order('id', 'asc')->select(),
            'classes'      => $classes,
            'classes_json' => json_encode($classes->toArray(), JSON_UNESCAPED_UNICODE),
            'departments'  => \app\model\Department::order('id', 'asc')->select(),
        ]);
    }

    /**
     * 获取选课记录
     */
    public function lists(Request $request)
    {
        $page     = max(1, (int) $request->param('page', 1));
        $limit    = min(100, max(1, (int) $request->param('limit', 15)));
        $keyword  = trim((string) $request->param('keyword', ''));
        $courseId = (int) $request->param('course_id', 0);
        $semester = trim((string) $request->param('semester', ''));

        $query = SelectCourse::alias('sc')
            ->join('ms_student s', 's.id = sc.student_id')
            ->join('ms_course c', 'c.id = sc.course_id')
            ->field('sc.id, sc.student_id, sc.course_id, sc.semester, sc.score, sc.status,
                     s.student_no, s.name AS student_name, c.name AS course_name, c.credit')
            ->order('sc.id', 'asc');

        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->whereLike('s.student_no', "%{$keyword}%")
                  ->whereOr('s.name', 'like', "%{$keyword}%")
                  ->whereOr('c.name', 'like', "%{$keyword}%");
            });
        }
        if ($courseId > 0) {
            $query->where('sc.course_id', $courseId);
        }
        if ($semester !== '') {
            $query->where('sc.semester', $semester);
        }

        $total = (clone $query)->count();
        $list  = $query->page($page, $limit)->select();

        $data = [];
        foreach ($list as $item) {
            $row = $item->toArray();
            $row['level'] = $row['score'] === null ? '未录入' : $this->level((float) $row['score']);
            $data[] = $row;
        }

        return json(['code' => 0, 'count' => $total, 'data' => $data]);
    }

    /**
     * 成绩等级换算
     */
    protected function level(float $score): string
    {
        if ($score >= 90) return '优秀';
        if ($score >= 80) return '良好';
        if ($score >= 70) return '中等';
        if ($score >= 60) return '及格';
        return '不及格';
    }

    /**
     * 新增选课
     */
    public function save(Request $request)
    {
        $studentId = (int) $request->post('student_id', 0);
        $courseId  = (int) $request->post('course_id', 0);

        if ($studentId < 1 || $courseId < 1) {
            return json(['code' => 0, 'msg' => '请选择学生和课程']);
        }

        $student = Student::find($studentId);
        $course  = Course::find($courseId);
        if (!$student || !$course) {
            return json(['code' => 0, 'msg' => '学生或课程不存在']);
        }

        $exist = SelectCourse::where('student_id', $studentId)->where('course_id', $courseId)->find();
        if ($exist) {
            if ($exist->status == 1) {
                return json(['code' => 0, 'msg' => '该学生已选此课程，不能重复选课']);
            }
            // 已退选的记录恢复为已选
            $exist->save(['status' => 1, 'semester' => $course->semester]);
        } else {
            SelectCourse::create([
                'student_id' => $studentId,
                'course_id'  => $courseId,
                'semester'   => $course->semester,
                'status'     => 1,
            ]);
        }


        return json(['code' => 1, 'msg' => '选课成功']);
    }

    /**
     * 开放选课的课程概览（管理员查看学生自主选课情况）
     */
    public function openCourses()
    {
        $courses = Course::where('is_open', 1)->where('status', 1)->order('id', 'asc')->select();
        $teacherMap = Teacher::column('name', 'id');

        $data = [];
        foreach ($courses as $course) {
            $data[] = [
                'id'             => $course->id,
                'course_no'      => $course->course_no,
                'name'           => $course->name,
                'credit'         => $course->credit,
                'semester'       => $course->semester,
                'teacher_name'   => $teacherMap[$course->teacher_id] ?? '未指定',
                'max_num'        => (int) $course->max_num,
                'selected_count' => SelectCourse::where('course_id', $course->id)->where('status', 1)->count(),
            ];
        }

        return json(['code' => 0, 'count' => count($data), 'data' => $data]);
    }

    /**
     * 按班级批量选课：把班级内所有在读学生加入指定课程
     */
    public function batchClass(Request $request)
    {
        $classId  = (int) $request->post('class_id', 0);
        $courseId = (int) $request->post('course_id', 0);

        if ($classId < 1 || $courseId < 1) {
            return json(['code' => 0, 'msg' => '请选择班级和课程']);
        }

        $class = SchoolClass::find($classId);
        $course = Course::find($courseId);
        if (!$class || !$course) {
            return json(['code' => 0, 'msg' => '班级或课程不存在']);
        }

        $students = Student::where('class_id', $classId)->where('status', 1)->select();
        if (empty($students)) {
            return json(['code' => 0, 'msg' => '该班级暂无在读学生']);
        }

        $added = 0;
        $skipped = 0;
        foreach ($students as $student) {
            $exist = SelectCourse::where('student_id', $student->id)
                ->where('course_id', $courseId)
                ->find();

            if ($exist) {
                if ((int) $exist->status === 1) {
                    $skipped++;
                    continue;
                }
                $exist->save(['status' => 1, 'semester' => $course->semester]);
                $added++;
                continue;
            }

            SelectCourse::create([
                'student_id' => $student->id,
                'course_id'  => $courseId,
                'semester'   => $course->semester,
                'status'     => 1,
            ]);
            $added++;
        }

        return json([
            'code' => 1,
            'msg'  => "已为「{$class->name}」{$added} 名学生办理《{$course->name}》选课"
                    . ($skipped > 0 ? "，{$skipped} 名学生已选过该课程" : ''),
        ]);
    }

    /**
     * 退课
     */
    public function delete(Request $request)
    {
        $id = (int) $request->post('id', 0);

        $record = SelectCourse::find($id);
        if (!$record) {
            return json(['code' => 0, 'msg' => '选课记录不存在']);
        }

        $record->save(['status' => 0]);

        return json(['code' => 1, 'msg' => '退课成功']);
    }
}
