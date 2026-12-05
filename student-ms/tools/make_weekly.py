# -*- coding: utf-8 -*-
"""按学院《毕业设计任务执行情况记录（学生）》模板填写每周执行情况。

以学院下发的模板为母版：封面信息表、填写说明和每周记录表的
表格宽度、行高、边框、合并方式均保持原样，只在既有单元格内填写内容，
并按"每周一页"克隆同一规格的周记录表。
"""
import copy
import os

from docx import Document
from docx.enum.text import WD_ALIGN_PARAGRAPH, WD_LINE_SPACING, WD_TAB_ALIGNMENT
from docx.enum.table import WD_ALIGN_VERTICAL
from docx.oxml.ns import qn
from docx.shared import Pt, Twips
from docx.table import Table
from docx.text.paragraph import Paragraph

TOOLS_DIR = os.path.dirname(os.path.abspath(__file__))
PROJECT_DIR = os.path.dirname(TOOLS_DIR)
ROOT_DIR = os.path.dirname(PROJECT_DIR)
TEMPLATE = os.path.join(ROOT_DIR, "毕业设计任务执行情况记录（学生）.docx")
OUT = os.path.join(PROJECT_DIR, "docs", "毕业设计任务执行情况记录.docx")
OUT_BLANK = os.path.join(PROJECT_DIR, "docs", "毕业设计任务执行情况记录（空白）.docx")

INFO = {"姓名": "郭佳辰", "学号": "2400012811",
        "专业": "信息安全", "班级": "信息安全2408班"}

WEEKS = [
    dict(no=12, date="2026.11.16—11.22",
         task="确定选题及指导老师。查阅学生管理系统相关资料，与指导老师沟通课题的可行性、"
              "技术路线和成果要求，明确课题名称与工作计划。",
         work=[
             "本周与指导教师毕柱兰老师进行了沟通，最终确定课题为“基于ThinkPHP6+Layui的"
             "学生管理系统的设计与实现”。明确系统面向超级管理员、教务管理员、辅导员、教师和"
             "学生五类角色使用，采用 ThinkPHP6 + Layui + MariaDB 技术路线，使用 Docker "
             "容器化部署。",
             "根据学院《每周执行情况要求》，梳理了毕业设计需要提交的过程性材料与成果清单，"
             "制定了第12周至第20周的工作计划。",
         ],
         self="优"),
    dict(no=13, date="2026.11.23—11.29",
         task="开展需求分析与资料学习。调研学院学生管理业务流程，梳理系统功能需求与角色权限；"
              "学习ThinkPHP6框架、Layui前端框架及RBAC权限控制相关知识。",
         work=[
             "通过查阅学院现有学生管理表格、走访教务办公室，梳理出账号权限、学生信息、"
             "班级院系、教师课程、选课成绩、请假资助、日志审计七类业务需求，确定超级管理员、"
             "教务管理员、辅导员、教师、学生五类角色及其数据范围，完成需求分析初稿。",
             "学习 ThinkPHP6 的路由、中间件管道和 ORM 机制，练习 Layui 的数据表格、表单和"
             "弹层组件，重点理解 RBAC 权限模型和菜单权限、操作权限两级控制的实现思路，"
             "为后续编码打下基础。",
         ],
         self="优"),
    dict(no=14, date="2026.11.30—12.06",
         task="搭建系统开发环境，创建数据库表；开发登录模块；同步撰写毕业设计论文"
              "（绪论、需求分析部分）。",
         work=[
             "使用 Docker Compose 搭建 Nginx + PHP-FPM + MariaDB 开发环境，编写 Dockerfile "
             "与容器入口脚本解决运行目录权限问题，配置 Nginx 的 PATH_INFO 转发规则。设计 "
             "student_ms 数据库，创建账号、角色、权限、账号角色、角色权限、院系、班级、"
             "学生、教师、课程、选课、请假、资助、登录日志、操作日志等 15 张数据表，并编写"
             "建库脚本和演示数据。",
             "完成登录页和登录接口开发，密码经加盐散列后存储并在登录时校验，连续输错密码"
             "达到阈值后临时锁定账号并提示剩余时间，登录成功与失败均写入登录日志。"
             "论文第1章绪论、第2章需求分析完成初稿。",
         ],
         self="优"),
    dict(no=15, date="2026.12.07—12.13",
         task="开发用户与权限管理模块、学生信息管理模块；同步撰写毕业设计论文"
              "（系统总体设计部分）。",
         work=[
             "完成账号管理、角色管理、权限管理三个模块。账号支持增删改查、密码重置和角色"
             "分配；角色支持按权限树勾选；权限分菜单权限与操作权限两级，菜单权限用于生成"
             "侧边导航，操作权限用于拦截接口调用。编写 CheckLogin 和 CheckPermission "
             "中间件，实现登录状态与接口级权限校验，超级管理员角色自动拥有全部权限。",
             "完成学生信息管理模块，支持按院系、班级、关键字组合查询，分页、新增、编辑、"
             "软删除、批量删除、详情查看和 CSV 名单导出；新增学生时自动创建用户名为学号、"
             "初始密码为 student123 的登录账号并绑定学生角色。论文第3章系统总体设计完成初稿。",
         ],
         self="优"),
    dict(no=16, date="2026.12.14—12.20",
         task="开发班级管理模块、课程与成绩管理模块；同步撰写毕业设计论文"
              "（数据库设计与系统实现部分）。",
         work=[
             "完成院系管理和班级管理模块，班级人数随学生新增、删除自动维护，删除班级前"
             "校验是否仍有学生，避免产生孤立数据。完成教师管理、课程管理和选课管理模块。"
             "课程可设置为开放选课并限制容量；选课支持管理员开放课程供学生自选、按班级批量"
             "选课和单独添加学生三种方式，使用数据库事务和行锁控制并发，唯一索引避免重复"
             "选课，退课后可恢复选课记录。",
             "完成成绩管理模块，支持单条录入、按“学号 成绩”格式批量粘贴录入、成绩修改和"
             "按课程统计平均分、最高分、最低分与及格率。论文第3章数据库设计完成 15 张数据表"
             "的字段说明，第4章系统实现同步撰写。",
         ],
         self="优"),
    dict(no=17, date="2026.12.21—12.27",
         task="开发系统日志与安全、公共功能模块，完成系统集成与优化；完成毕业设计论文初稿。",
         work=[
             "完成登录日志和操作日志模块。操作日志由中间件自动记录新增、修改、删除类请求的"
             "操作人、模块、动作、参数、IP 和结果，密码等敏感参数做掩码处理；增加输入过滤"
             "中间件，对请求参数统一去除 HTML 标签，防范存储型 XSS。完成个人资料、修改密码、"
             "控制台数据面板等公共功能。",
             "按角色实现差异化工作台：管理员查看全校汇总数据并逐级下钻，辅导员以班级为主"
             "视图处理请假审批和资助，教师查看本人所授课程与班级学生，学生查看本人成绩、"
             "请假、资助并自助选课、维护联系方式。针对学生数据量大的场景，增加院系—班级—"
             "学生三级分布浏览，学生相关下拉改为院系、班级级联选择，避免一次渲染全部学生。",
             "集成阶段统一了页面样式、查询栏、表格与分页，修复菜单加载、标签页切换、班级"
             "人数同步等问题。毕业设计论文初稿完成，含五章正文及总结、致谢、参考文献和附录，"
             "提交指导教师审阅。",
         ],
         self="优"),
    dict(no=18, date="2026.12.28—2027.01.03",
         task="系统功能测试与修复；系统部署与网站发布；完善毕业设计论文，准备答辩PPT。",
         work=[
             "按照需求功能点设计 25 个测试用例，覆盖登录与账号锁定、权限拦截、学生与教务"
             "业务、角色数据范围和日志管理，通过页面操作和接口调用两种方式执行，全部通过；"
             "测试过程中修复了班级人数未同步、批量成绩按学号匹配错误、侧边栏菜单加载异常"
             "等问题。",
             "使用 Docker Compose 完成系统部署，执行 docker compose up -d 一条命令即可启动 "
             "Nginx、PHP-FPM 和 MariaDB 三个服务，编写部署说明并完成访问验证。根据指导教师"
             "意见补充测试章节和系统运行截图，修改论文；完成答辩 PPT 初稿。",
         ],
         self="优"),
    dict(no=19, date="2027.01.04—01.10",
         task="毕业设计论文定稿；参加毕业答辩（现场演示系统功能）。",
         work=[
             "根据指导教师第二轮修改意见，调整论文章节结构和图表编号，补充权限模型、角色"
             "数据范围与测试结果的说明，论文定稿并按学院模板排版。",
             "按答辩要求准备演示环境和演示账号，现场依次演示登录、权限分配、学生与班级"
             "管理、选课与成绩录入、请假审批和操作日志等功能，并对答辩组提出的并发选课、"
             "数据备份和权限安全等问题进行回答。答辩后按意见整理修改记录，完善相关材料。",
         ],
         self="优"),
    dict(no=20, date="2027.01.11—01.17",
         task="提交全部成果及过程性材料，完成成果材料归档。",
         work=[
             "整理并提交毕业设计全部材料：毕业设计任务执行情况记录、毕业论文、答辩 PPT 和"
             "源代码。源代码按目录结构打包，附数据库脚本、Docker 部署文件和部署说明；论文按"
             "学院要求命名并提交电子版和纸质版，过程性记录经指导教师签字后一并归档。",
             "核对材料清单，确认内容完整、命名规范，完成毕业设计成果材料归档，毕业设计"
             "工作结束。",
         ],
         self="优"),
]


def set_run_font(run, size=12, cn="宋体"):
    """统一中西文字体，保证在 Word/WPS 中显示一致。"""
    run.font.name = "Times New Roman"
    run.font.size = Pt(size)
    rpr = run._element.get_or_add_rPr()
    fonts = rpr.get_or_add_rFonts()
    fonts.set(qn("w:ascii"), "Times New Roman")
    fonts.set(qn("w:hAnsi"), "Times New Roman")
    fonts.set(qn("w:eastAsia"), cn)
    fonts.set(qn("w:hint"), "eastAsia")


def clear_paragraph(par):
    for run in list(par.runs):
        run._element.getparent().remove(run._element)


def format_content_par(par, text, size=12):
    par.alignment = WD_ALIGN_PARAGRAPH.JUSTIFY
    fmt = par.paragraph_format
    fmt.line_spacing_rule = WD_LINE_SPACING.EXACTLY
    fmt.line_spacing = Pt(20)          # 固定值 20 磅，保证一页排满且不溢页
    fmt.space_before = None
    fmt.space_after = None
    fmt.first_line_indent = None
    # 首行缩进两个字符（12 磅 × 2 = 24 磅）
    fmt.first_line_indent = Pt(size * 2)
    run = par.add_run(text)
    set_run_font(run, size)


def fill_block(cell, blocks):
    """在"标签 + 空行"单元格中写入正文，正文可从新行开始。"""
    for par in cell.paragraphs[1:]:
        par._element.getparent().remove(par._element)
    for text in blocks:
        par = cell.add_paragraph()
        format_content_par(par, text)


def fill_week(table, week):
    # 第一行：本周任务、要求
    fill_block(table.rows[0].cells[0], [week["task"]])
    # 第二行：任务计划执行情况
    fill_block(table.rows[1].cells[0], week["work"])
    # 第三行：学生自评成绩；教师评价成绩留空，由教师现场填写
    par = table.rows[2].cells[1].paragraphs[0]
    clear_paragraph(par)
    par.alignment = WD_ALIGN_PARAGRAPH.CENTER
    run = par.add_run(week["self"])
    set_run_font(run, 12)
    clear_paragraph(table.rows[2].cells[3].paragraphs[0])


def fill_header(par, week):
    clear_paragraph(par)
    par.alignment = WD_ALIGN_PARAGRAPH.LEFT
    # 右对齐制表位与表格右边线对齐（表格总宽 8630 缇），周次靠左、起止时间靠右
    par.paragraph_format.tab_stops.add_tab_stop(Twips(8630), WD_TAB_ALIGNMENT.RIGHT)
    run = par.add_run("第 %d 周\t起止时间：%s"
                      % (week["no"], week["date"]))
    set_run_font(run, 14)


def fill_blank_header(par):
    """空白版：周次空位收窄，起止时间靠右。"""
    clear_paragraph(par)
    par.alignment = WD_ALIGN_PARAGRAPH.LEFT
    par.paragraph_format.tab_stops.add_tab_stop(Twips(8630), WD_TAB_ALIGNMENT.RIGHT)
    run = par.add_run("第    周\t起止时间：")
    set_run_font(run, 14)


def clear_week_placeholders(table):
    """空白版：自评、教师评价两格留白，供手写。"""
    for idx in (1, 3):
        clear_paragraph(table.rows[2].cells[idx].paragraphs[0])


def fill_cover(table):
    for row, key in zip(table.rows, ["姓名", "学号", "专业", "班级"]):
        for cell in row.cells:
            cell.vertical_alignment = WD_ALIGN_VERTICAL.BOTTOM
        par = row.cells[1].paragraphs[0]
        par.alignment = WD_ALIGN_PARAGRAPH.CENTER
        run = par.add_run(INFO[key])
        set_run_font(run, 14)


def strip_cloned_ids(element):
    """去掉克隆段落里的 paraId 与书签，避免重复标识。"""
    w14 = "{http://schemas.microsoft.com/office/word/2010/wordml}"
    for node in element.iter():
        for attr in list(node.attrib):
            if attr.startswith(w14) and attr.endswith("paraId"):
                del node.attrib[attr]
    for tag in ("w:bookmarkStart", "w:bookmarkEnd"):
        for node in list(element.iter(qn(tag))):
            node.getparent().remove(node)


def build(blank=False):
    doc = Document(TEMPLATE)
    doc.core_properties.title = ("毕业设计任务执行情况记录（空白）"
                                 if blank else "毕业设计任务执行情况记录")
    doc.core_properties.author = INFO["姓名"]

    # 封面信息表：空白版留空，供手写
    if not blank:
        fill_cover(doc.tables[0])

    body = doc.element.body
    week_table = doc.tables[1]
    header_par = week_table._tbl.getprevious()          # "第 周 …… 起止时间"
    spacer_par = header_par.getprevious()               # 周记录页顶部的空行
    tail_par = week_table._tbl.getnext()                # 文档末尾的空段落

    # 先克隆出第13—20周的页面，再统一填内容，克隆体保持模板原貌
    week_blocks = [(spacer_par, header_par, week_table._tbl)]
    for _ in WEEKS[1:]:
        new_spacer = copy.deepcopy(spacer_par)
        new_header = copy.deepcopy(header_par)
        new_table = copy.deepcopy(week_table._tbl)
        strip_cloned_ids(new_spacer)
        strip_cloned_ids(new_header)
        strip_cloned_ids(new_table)
        Paragraph(new_spacer, doc).paragraph_format.page_break_before = True
        tail_par.addprevious(new_spacer)
        tail_par.addprevious(new_header)
        tail_par.addprevious(new_table)
        week_blocks.append((new_spacer, new_header, new_table))

    # 填写每周内容；空白版只清空可填写项，保留表格和栏目
    for week, (_, header, tbl) in zip(WEEKS, week_blocks):
        if blank:
            fill_blank_header(Paragraph(header, doc))
            clear_week_placeholders(Table(tbl, doc))
        else:
            fill_header(Paragraph(header, doc), week)
            fill_week(Table(tbl, doc), week)

    out = OUT_BLANK if blank else OUT
    os.makedirs(os.path.dirname(out), exist_ok=True)
    doc.save(out)
    print("saved:", out)


if __name__ == "__main__":
    build()
    build(blank=True)
