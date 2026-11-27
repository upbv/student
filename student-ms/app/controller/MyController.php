<?php

namespace app\controller;

use app\model\Aid;
use app\model\Course;
use app\model\Department;
use app\model\Leave;
use app\model\SchoolClass;
use app\model\SelectCourse;
use app\model\Student;
use app\service\AuthService;
use think\facade\Db;
use think\Request;

/**
 * 学生自助服务控制器：我的成绩、我的请假、我的资助
 */
class MyController
{
    /**
     * 当前账号绑定的学生ID
     */
    protected function studentId(): int
    {
        return AuthService::studentId();
    }

    protected function emptyList()
    {
        return json(['code' => 0, 'count' => 0, 'data' => []]);
    }

    /**
     * 当前账号未绑定学生记录
     */
    protected function unboundList()
    {
        return json(['code' => 0, 'bound' => false, 'count' => 0, 'data' => []]);
    }

    /* ==================== 个人信息 ==================== */

    public function info()
    {
        return view('my/info', [
            'title' => '学生管理系统 - 个人信息',
        ]);
    }

    /**
     * 本人学籍信息
     */
    public function infoDetail()
    {
        $studentId = $this->studentId();
        if ($studentId < 1) {
            return json(['code' => 1, 'bound' => false, 'data' => []]);
        }

        $student = Student::find($studentId);
        if (!$student) {
            return json(['code' => 0, 'msg' => '学生信息不存在']);
        }

        $class = SchoolClass::find($student->class_id);
        $dept  = $class ? Department::find($class->department_id) : null;

        return json(['code' => 1, 'data' => [
            'student_no'      => $student->student_no,
            'name'            => $student->name,
            'gender_text'     => $student->gender_text,
            'birthday'        => $student->birthday ?: '',
            'department_name' => $dept->name ?? '未设置',
            'class_name'      => $class->name ?? '未分班',
            'status_text'     => $student->status_text,
            'phone'           => $student->phone,
            'email'           => $student->email,
            'address'         => $student->address,
        ]]);
    }

    /**
     * 学生维护本人联系方式（学号、姓名、班级等由教务管理）
     */
    public function infoSave(Request $request)
    {
        $studentId = $this->studentId();
        if ($studentId < 1) {
            return json(['code' => 0, 'msg' => '当前账号未绑定学生信息']);
        }

        $phone   = trim((string) $request->post('phone', ''));
        $email   = trim((string) $request->post('email', ''));
        $address = trim((string) $request->post('address', ''));

        if ($phone !== '' && !preg_match('/^[0-9+\-\s]{6,20}$/', $phone)) {
            return json(['code' => 0, 'msg' => '联系电话格式不正确']);
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return json(['code' => 0, 'msg' => '邮箱格式不正确']);
        }
        if (mb_strlen($address) > 200) {
            return json(['code' => 0, 'msg' => '家庭住址过长']);
        }

        $student = Student::find($studentId);
        if (!$student) {
            return json(['code' => 0, 'msg' => '学生信息不存在']);
        }

        $student->save([
            'phone'   => $phone,
            'email'   => $email,
            'address' => $address,
        ]);

        return json(['code' => 1, 'msg' => '个人信息已保存']);
    }

    /* ==================== 选课中心 ==================== */

    public function courses()
    {
        return view('my/courses', [
            'title' => '学生管理系统 - 选课中心',
        ]);
    }

    /**
     * 开放选课的课程列表（含本人选课状态）
     */
    public function courseList()
    {
        $studentId = $this->studentId();
        if ($studentId < 1) {
            return $this->unboundList();
        }

        $courses = Course::where('is_open', 1)
            ->where('status', 1)
            ->order('id', 'asc')
            ->select();

        $ids = [];
        foreach ($courses as $course) {
            $ids[] = $course->id;
        }
        if (empty($ids)) {
            return json(['code' => 0, 'count' => 0, 'data' => []]);
        }

        // 每门课程已选人数
        $countMap = [];
        $rows = SelectCourse::whereIn('course_id', $ids)
            ->where('status', 1)
            ->field('course_id, COUNT(*) AS num')
            ->group('course_id')
            ->select();
        foreach ($rows as $row) {
            $countMap[(int) $row->course_id] = (int) $row->num;
        }

        // 本人选课记录
        $mine = [];
        foreach (SelectCourse::where('student_id', $studentId)->whereIn('course_id', $ids)->select() as $record) {
            $mine[(int) $record->course_id] = $record;
        }

        $teacherMap = \app\model\Teacher::column('name', 'id');

        $data = [];
        foreach ($courses as $course) {
            $selected = $countMap[(int) $course->id] ?? 0;
            $record   = $mine[(int) $course->id] ?? null;
            $myStatus = $record && (int) $record->status === 1 ? 1 : 0;
            $full     = (int) $course->max_num > 0 && $selected >= (int) $course->max_num;

            $data[] = [
                'course_id'      => $course->id,
                'course_no'      => $course->course_no,
                'name'           => $course->name,
                'credit'         => $course->credit,
                'semester'       => $course->semester,
                'teacher_name'   => $teacherMap[$course->teacher_id] ?? '未指定',
                'max_num'        => (int) $course->max_num,
                'selected_count' => $selected,
                'my_status'      => $myStatus,
                'record_id'      => $record ? (int) $record->id : 0,
                'my_score'       => $record ? $record->score : null,
                'full'           => $full,
            ];
        }

        return json(['code' => 0, 'count' => count($data), 'data' => $data]);
    }

    /**
     * 学生自主选课（容量校验 + 行锁，避免超选）
     */
    public function courseSelect(Request $request)
    {
        $studentId = $this->studentId();
        if ($studentId < 1) {
            return json(['code' => 0, 'msg' => '当前账号未绑定学生信息，无法选课']);
        }

        $courseId = (int) $request->post('course_id', 0);
        if ($courseId < 1) {
            return json(['code' => 0, 'msg' => '请选择课程']);
        }

        try {
            Db::transaction(function () use ($studentId, $courseId) {
                $course = Course::where('id', $courseId)->lock(true)->find();
                if (!$course || (int) $course->status !== 1 || (int) $course->is_open !== 1) {
                    throw new \Exception('该课程未开放选课');
                }

                $exist = SelectCourse::where('student_id', $studentId)
                    ->where('course_id', $courseId)
                    ->find();
                if ($exist && (int) $exist->status === 1) {
                    throw new \Exception('你已选过该课程');
                }

                $count = SelectCourse::where('course_id', $courseId)->where('status', 1)->count();
                if ((int) $course->max_num > 0 && $count >= (int) $course->max_num) {
                    throw new \Exception('该课程选课人数已满');
                }

                if ($exist) {
                    $exist->save(['status' => 1, 'semester' => $course->semester]);
                } else {
                    SelectCourse::create([
                        'student_id' => $studentId,
                        'course_id'  => $courseId,
                        'semester'   => $course->semester,
                        'status'     => 1,
                    ]);
                }
            });
        } catch (\Exception $e) {
            return json(['code' => 0, 'msg' => $e->getMessage()]);
        }

        return json(['code' => 1, 'msg' => '选课成功']);
    }

    /**
     * 学生自主退课（已有成绩的课程不允许退课）
     */
    public function courseDrop(Request $request)
    {
        $studentId = $this->studentId();
        if ($studentId < 1) {
            return json(['code' => 0, 'msg' => '当前账号未绑定学生信息']);
        }

        $id = (int) $request->post('id', 0);
        $record = SelectCourse::find($id);
        if (!$record || (int) $record->student_id !== $studentId) {
            return json(['code' => 0, 'msg' => '选课记录不存在']);
        }
        if ((int) $record->status === 0) {
            return json(['code' => 0, 'msg' => '该课程已退选']);
        }
        if ($record->score !== null) {
            return json(['code' => 0, 'msg' => '该课程已有成绩，不能退课']);
        }

        $record->save(['status' => 0]);

        return json(['code' => 1, 'msg' => '退课成功']);
    }

    /* ==================== 我的成绩 ==================== */

    public function grade()
    {
        return view('my/grade', [
            'title' => '学生管理系统 - 我的成绩',
        ]);
    }

    public function gradeList()
    {
        $studentId = $this->studentId();
        if ($studentId < 1) {
            return json(['code' => 1, 'bound' => false, 'data' => ['list' => [], 'stats' => [
                'courseCount' => 0, 'creditTotal' => 0, 'avgScore' => '-',
            ]]]);
        }

        $list = SelectCourse::alias('sc')
            ->join('ms_course c', 'c.id = sc.course_id')
            ->leftJoin('ms_teacher t', 't.id = c.teacher_id')
            ->where('sc.student_id', $studentId)
            ->field('sc.id, sc.semester, sc.score, sc.status, c.name AS course_name,
                     c.credit, c.course_type, t.name AS teacher_name')
            ->order('sc.id', 'asc')
            ->select();

        $data    = [];
        $credits = 0.0;
        $sum     = 0.0;
        $scored  = 0;
        $selected = 0;

        foreach ($list as $item) {
            $row = $item->toArray();
            $row['level']       = $row['score'] === null ? '未录入' : $this->level((float) $row['score']);
            $row['status_text'] = $item->status == 1 ? '已选' : '已退';

            if ($item->status == 1) {
                $selected++;
                $credits += (float) $row['credit'];
                if ($row['score'] !== null) {
                    $sum += (float) $row['score'];
                    $scored++;
                }
            }
            $data[] = $row;
        }

        return json(['code' => 1, 'data' => [
            'list'  => $data,
            'stats' => [
                'courseCount' => $selected,
                'creditTotal' => round($credits, 1),
                'avgScore'    => $scored ? round($sum / $scored, 1) : '-',
            ],
        ]]);
    }

    protected function level(float $score): string
    {
        if ($score >= 90) return '优秀';
        if ($score >= 80) return '良好';
        if ($score >= 70) return '中等';
        if ($score >= 60) return '及格';
        return '不及格';
    }

    /* ==================== 我的请假 ==================== */

    public function leave()
    {
        return view('my/leave', [
            'title' => '学生管理系统 - 我的请假',
        ]);
    }

    public function leaveList()
    {
        $studentId = $this->studentId();
        if ($studentId < 1) {
            return $this->unboundList();
        }

        $list = Leave::where('student_id', $studentId)
            ->order('id', 'desc')
            ->limit(50)
            ->select();

        $data = [];
        foreach ($list as $item) {
            $row = $item->toArray();
            $row['type_text']   = $item->type_text;
            $row['status_text'] = $item->status_text;
            $data[] = $row;
        }

        return json(['code' => 0, 'count' => count($data), 'data' => $data]);
    }

    public function leaveSave(Request $request)
    {
        $studentId = $this->studentId();
        if ($studentId < 1) {
            return json(['code' => 0, 'msg' => '当前账号未绑定学生信息，无法申请请假']);
        }

        $type   = (int) $request->post('type', 1);
        $start  = trim((string) $request->post('start_date', ''));
        $end    = trim((string) $request->post('end_date', ''));
        $reason = trim((string) $request->post('reason', ''));

        if (!in_array($type, [1, 2, 3], true)) {
            return json(['code' => 0, 'msg' => '请选择请假类型']);
        }

        $startTs = strtotime($start);
        $endTs   = strtotime($end);
        if (!$startTs || !$endTs) {
            return json(['code' => 0, 'msg' => '请选择请假起止日期']);
        }
        if ($endTs < $startTs) {
            return json(['code' => 0, 'msg' => '结束日期不能早于开始日期']);
        }
        if ($reason === '') {
            return json(['code' => 0, 'msg' => '请填写请假事由']);
        }

        $days = round(($endTs - $startTs) / 86400 + 1, 1);

        Leave::create([
            'student_id' => $studentId,
            'type'       => $type,
            'start_date' => date('Y-m-d', $startTs),
            'end_date'   => date('Y-m-d', $endTs),
            'days'       => $days,
            'reason'     => $reason,
            'status'     => 0,
        ]);

        return json(['code' => 1, 'msg' => '请假申请已提交，等待辅导员审批']);
    }

    /* ==================== 我的资助 ==================== */

    public function aid()
    {
        return view('my/aid', [
            'title' => '学生管理系统 - 我的资助',
        ]);
    }

    public function aidList()
    {
        $studentId = $this->studentId();
        if ($studentId < 1) {
            return $this->unboundList();
        }

        $list = Aid::where('student_id', $studentId)
            ->order('id', 'desc')
            ->select();

        $data = [];
        foreach ($list as $item) {
            $row = $item->toArray();
            $row['type_text']   = $item->type_text;
            $row['status_text'] = $item->status_text;
            $data[] = $row;
        }

        return json(['code' => 0, 'count' => count($data), 'data' => $data]);
    }
}
