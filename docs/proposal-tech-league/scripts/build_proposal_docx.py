"""Build Google-Docs-safe, Guidebook-compliant Proposal Teknis (.docx) for SERBAI.

Compiles docs/proposal-tech-league/proposal-teknis.md + standalone diagrams in gambar/*.png
into docs/proposal-tech-league/SoftDev_NamaTim_NamaKetua_Proposal_Draft.docx.

Guidebook Tech League 2026 (Hal. 16):
- Paper: A4 Portrait (210 mm x 297 mm)
- Margins: Left 4 cm, Top 3 cm, Right 3 cm, Bottom 3 cm (printable width = 14 cm)
- Fonts: Times New Roman (14 pt titles, 12 pt body, italic foreign terms), Courier New 10 pt code
- Spacing & alignment: 1.5 line spacing, justified for body prose
- Page limits: Body (Bab B-G) <= 10 pages, References (Bab H) <= 1 page, Appendix (Bab I) <= 5 pages
- Code blocks: ONLY in Appendix, max 10 lines per block
"""

from __future__ import annotations

import os
import re
import tempfile
from pathlib import Path

from docx import Document
from docx.enum.table import WD_ALIGN_VERTICAL, WD_TABLE_ALIGNMENT
from docx.enum.text import WD_ALIGN_PARAGRAPH, WD_LINE_SPACING
from docx.oxml import OxmlElement, parse_xml
from docx.oxml.ns import nsdecls, qn
from docx.shared import Cm, Mm, Pt, RGBColor
from PIL import Image, ImageDraw, ImageFont

REPO_ROOT = Path(__file__).resolve().parents[3]
PROPOSAL_DIR = REPO_ROOT / "docs" / "proposal-tech-league"
GAMBAR_DIR = REPO_ROOT / "gambar"
MD_PATH = PROPOSAL_DIR / "proposal-teknis.md"
OUT_DOCX = PROPOSAL_DIR / "SoftDev_NamaTim_NamaKetua_Proposal_Draft.docx"

PRINTABLE_WIDTH_CM = 14.0
COLOR_DARK = RGBColor(0x0F, 0x17, 0x2A)
COLOR_BODY = RGBColor(0x1E, 0x29, 0x3B)
COLOR_MUTED = RGBColor(0x47, 0x55, 0x69)
COLOR_TEAL_HEX = "0F766E"
COLOR_STRIPE_HEX = "F8FAFC"
COLOR_BORDER_HEX = "CBD5E1"
COLOR_GUIDE_BG_HEX = "FEF9C3"
COLOR_GUIDE_BORDER_HEX = "D97706"
COLOR_GUIDE_TEXT = RGBColor(0x92, 0x40, 0x0E)
COLOR_CODE_BG_HEX = "F8FAFC"

SCHEMA_SUMMARY_ROWS = [
    ("1", "Tenant", "users", "PK id (uuid); UK email; name, password"),
    ("2", "Tenant", "restaurants", "PK id; FK owner_id; opening_cash_balance, qris_mode, pg_credentials*"),
    ("3", "Katalog", "categories", "PK id; FK restaurant_id; name"),
    ("4", "Katalog", "products", "PK id; FK restaurant_id, category_id?; selling_price, packaging/labor/overhead, target_margin"),
    ("5", "Inventori", "ingredients", "PK id; FK restaurant_id; unit, stock, minimum_stock, current_price, waste_rate, quality_score"),
    ("6", "Inventori", "recipes", "PK id; FK product_id, ingredient_id; quantity (per batch)"),
    ("7", "Inventori", "ingredient_price_histories", "PK id; FK ingredient_id; old_price?, price, recorded_at"),
    ("8", "POS/QRIS", "sales", "PK id; UK invoice_number; FK restaurant_id, cashier_id; payment_method/status, stock_deducted_at"),
    ("9", "POS/QRIS", "sale_details", "PK id; FK sale_id, product_id, promotion_id?; qty, unit_price, unit_cost (snapshot HPP)"),
    ("10", "Arus Kas", "cash_transactions", "PK id; FK restaurant_id, user_id, UK sale_id?; type (in/out), category, amount, status"),
    ("11", "Arus Kas", "purchase_details", "PK id; FK cash_transaction_id, ingredient_id; quantity, unit_price"),
    ("12", "Promo", "promotions", "PK id; FK restaurant_id, recommendation_id?, approved_by?; type, source, promo_price, status"),
    ("13", "Promo", "promotion_details", "PK id; FK promotion_id, product_id; quantity, item_role (item/target/decoy)"),
    ("14", "Target AI", "profit_targets", "PK id; FK restaurant_id; target_amount, start_date, end_date"),
    ("15", "Agen AI", "chat_sessions", "PK id; FK restaurant_id, user_id; title, created_at"),
    ("16", "Agen AI", "chat_messages", "PK id; FK session_id; sender (user/ai), message, metadata (json widget/sources)"),
    ("17", "Agen AI", "ai_recommendations", "PK id; FK restaurant_id, user_id, session_id?, profit_target_id?; type, status, cost_snapshot, data"),
    ("18", "Agen AI", "agent_execution_logs", "PK id; FK restaurant_id, user_id?, session_id?, recommendation_id?; tool_name, status, latency_ms"),
]

SCREENSHOT_SLOTS = [
    ("Lampiran I.1", "/dashboard", "Dasbor ringkasan keuangan, arus kas 30 hari, peringkat menu, & kuota AI (X/5)."),
    ("Lampiran I.2", "/pos (Modal QRIS)", "Kasir POS multi-item dengan modal pembayaran Dual-Mode QRIS dinamis."),
    ("Lampiran I.3", "/products (Resep BOM)", "Daftar menu dengan slide-over resep BOM & kalkulasi HPP efektif otomatis."),
    ("Lampiran I.4", "/ai/bundling", "Antrean bundling AI (kuota maks. 5 pending) & panel Jejak Eksekusi Agen."),
    ("Lampiran I.5", "/ai/ingredients", "Alternatif bahan baku AI berbasis Simulasi Skor 0–100 (Before vs After)."),
    ("Lampiran I.6", "/ai/chat", "AI Business Chatbot multi-sesi dengan rich analytics widget & tool trace."),
]


def set_run_font(run, name: str = "Times New Roman", size_pt: float = 12, bold: bool = False, italic: bool = False, color: RGBColor | None = None):
    run.font.name = name
    rpr = run._r.get_or_add_rPr()
    rfonts = rpr.get_or_add_rFonts()
    rfonts.set(qn("w:ascii"), name)
    rfonts.set(qn("w:hAnsi"), name)
    rfonts.set(qn("w:cs"), name)
    rfonts.set(qn("w:eastAsia"), name)
    run.font.size = Pt(size_pt)
    run.bold = bold
    run.italic = italic
    if color is not None:
        run.font.color.rgb = color


def set_paragraph_shading(paragraph, fill_hex: str, left_border_hex: str | None = None, box_border_hex: str | None = None):
    ppr = paragraph._p.get_or_add_pPr()
    shd = parse_xml(f'<w:shd {nsdecls("w")} w:val="clear" w:color="auto" w:fill="{fill_hex}"/>')
    ppr.append(shd)
    if left_border_hex or box_border_hex:
        parts = []
        if box_border_hex:
            for side in ("top", "left", "bottom", "right"):
                parts.append(f'<w:{side} w:val="single" w:sz="4" w:space="4" w:color="{box_border_hex}"/>')
        elif left_border_hex:
            parts.append(f'<w:left w:val="single" w:sz="18" w:space="6" w:color="{left_border_hex}"/>')
        ppr.append(parse_xml(f'<w:pBdr {nsdecls("w")}>{"".join(parts)}</w:pBdr>'))


def set_cell_shading(cell, fill_hex: str):
    tc_pr = cell._tc.get_or_add_tcPr()
    for old in tc_pr.findall(qn("w:shd")):
        tc_pr.remove(old)
    tc_pr.append(parse_xml(f'<w:shd {nsdecls("w")} w:val="clear" w:color="auto" w:fill="{fill_hex}"/>'))


def set_cell_margins(cell, top: int = 38, bottom: int = 38, left: int = 72, right: int = 72):
    tc_pr = cell._tc.get_or_add_tcPr()
    for old in tc_pr.findall(qn("w:tcMar")):
        tc_pr.remove(old)
    tc_mar = parse_xml(
        f'<w:tcMar {nsdecls("w")}>'
        f'<w:top w:w="{top}" w:type="dxa"/>'
        f'<w:left w:w="{left}" w:type="dxa"/>'
        f'<w:bottom w:w="{bottom}" w:type="dxa"/>'
        f'<w:right w:w="{right}" w:type="dxa"/>'
        f'</w:tcMar>'
    )
    tc_pr.append(tc_mar)


def set_table_borders(table, color_hex: str = COLOR_BORDER_HEX, sz: int = 4):
    tbl_pr = table._tbl.tblPr
    for old in tbl_pr.findall(qn("w:tblBorders")):
        tbl_pr.remove(old)
    borders = parse_xml(
        f'<w:tblBorders {nsdecls("w")}>'
        f'<w:top w:val="single" w:sz="{sz}" w:space="0" w:color="{color_hex}"/>'
        f'<w:left w:val="single" w:sz="{sz}" w:space="0" w:color="{color_hex}"/>'
        f'<w:bottom w:val="single" w:sz="{sz}" w:space="0" w:color="{color_hex}"/>'
        f'<w:right w:val="single" w:sz="{sz}" w:space="0" w:color="{color_hex}"/>'
        f'<w:insideH w:val="single" w:sz="{sz}" w:space="0" w:color="{color_hex}"/>'
        f'<w:insideV w:val="single" w:sz="{sz}" w:space="0" w:color="{color_hex}"/>'
        f'</w:tblBorders>'
    )
    tbl_pr.append(borders)


def set_table_col_widths(table, col_widths_cm: list[float]):
    """Apply explicit fixed widths in twips to tblW, tblGrid, and every cell (Google-Docs-safe)."""
    assert abs(sum(col_widths_cm) - PRINTABLE_WIDTH_CM) < 0.05, f"Column sum {sum(col_widths_cm)} != {PRINTABLE_WIDTH_CM}"
    twips = [int(round(w * 566.929)) for w in col_widths_cm]
    total_twips = sum(twips)

    table.autofit = False
    table.alignment = WD_TABLE_ALIGNMENT.CENTER

    tbl_pr = table._tbl.tblPr
    for tag in ("w:tblW", "w:tblLayout"):
        for old in tbl_pr.findall(qn(tag)):
            tbl_pr.remove(old)
    tbl_pr.append(parse_xml(f'<w:tblW {nsdecls("w")} w:w="{total_twips}" w:type="dxa"/>'))
    tbl_pr.append(parse_xml(f'<w:tblLayout {nsdecls("w")} w:type="fixed"/>'))

    tbl_grid = table._tbl.tblGrid
    if tbl_grid is None:
        tbl_grid = OxmlElement("w:tblGrid")
        table._tbl.insert(1, tbl_grid)
    for child in list(tbl_grid):
        tbl_grid.remove(child)
    for tw in twips:
        grid_col = OxmlElement("w:gridCol")
        grid_col.set(qn("w:w"), str(tw))
        tbl_grid.append(grid_col)

    for row in table.rows:
        for idx, cell in enumerate(row.cells):
            tc_pr = cell._tc.get_or_add_tcPr()
            for old in tc_pr.findall(qn("w:tcW")):
                tc_pr.remove(old)
            tc_pr.append(parse_xml(f'<w:tcW {nsdecls("w")} w:w="{twips[idx]}" w:type="dxa"/>'))


def mark_header_row(row):
    tr_pr = row._tr.get_or_add_trPr()
    tr_pr.append(parse_xml(f'<w:tblHeader {nsdecls("w")}/>'))
    tr_pr.append(parse_xml(f'<w:cantSplit {nsdecls("w")}/>'))


def prevent_row_split(row):
    tr_pr = row._tr.get_or_add_trPr()
    tr_pr.append(parse_xml(f'<w:cantSplit {nsdecls("w")}/>'))


INLINE_TOKEN_RE = re.compile(r"(\*\*\*[^*]+\*\*\*|\*\*[^*]+\*\*|\*[^*]+\*|`[^`]+`)")


def append_rich_text(paragraph, text: str, base_size: float = 12, base_color: RGBColor = COLOR_BODY, base_bold: bool = False, base_italic: bool = False):
    """Parse **bold**, *italic*, ***bold-italic***, and `code` tokens cleanly into Word runs."""
    pos = 0
    for m in INLINE_TOKEN_RE.finditer(text):
        if m.start() > pos:
            r = paragraph.add_run(text[pos : m.start()])
            set_run_font(r, "Times New Roman", base_size, bold=base_bold, italic=base_italic, color=base_color)
        tok = m.group(0)
        if tok.startswith("***") and tok.endswith("***"):
            r = paragraph.add_run(tok[3:-3])
            set_run_font(r, "Times New Roman", base_size, bold=True, italic=True, color=base_color)
        elif tok.startswith("**") and tok.endswith("**"):
            inner = tok[2:-2]
            if "*" in inner or "`" in inner:
                append_rich_text(paragraph, inner, base_size, base_color, base_bold=True, base_italic=base_italic)
            else:
                r = paragraph.add_run(inner)
                set_run_font(r, "Times New Roman", base_size, bold=True, italic=base_italic, color=base_color)
        elif tok.startswith("*") and tok.endswith("*"):
            r = paragraph.add_run(tok[1:-1])
            set_run_font(r, "Times New Roman", base_size, bold=base_bold, italic=True, color=base_color)
        elif tok.startswith("`") and tok.endswith("`"):
            code_size = max(7.5, base_size - 1.5)
            r = paragraph.add_run(tok[1:-1])
            set_run_font(r, "Courier New", code_size, bold=base_bold, italic=False, color=RGBColor(0x0F, 0x76, 0x6E))
        pos = m.end()
    if pos < len(text):
        r = paragraph.add_run(text[pos:])
        set_run_font(r, "Times New Roman", base_size, bold=base_bold, italic=base_italic, color=base_color)


def add_body_p(doc: Document, text: str, space_after: float = 3.0, line_spacing: float = 1.5, align=WD_ALIGN_PARAGRAPH.JUSTIFY, size: float = 12, left_indent_cm: float = 0.0, first_line_cm: float = 0.0):
    p = doc.add_paragraph()
    p.alignment = align
    pf = p.paragraph_format
    pf.line_spacing_rule = WD_LINE_SPACING.MULTIPLE
    pf.line_spacing = line_spacing
    pf.space_before = Pt(0)
    pf.space_after = Pt(space_after)
    if left_indent_cm:
        pf.left_indent = Cm(left_indent_cm)
    if first_line_cm:
        pf.first_line_indent = Cm(first_line_cm)
    append_rich_text(p, text, base_size=size, base_color=COLOR_BODY)
    return p


def add_guide_bar(doc: Document, file_ref: str, location_text: str, action_hint: str = "Hapus baris kuning ini sebelum ekspor PDF"):
    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.LEFT
    pf = p.paragraph_format
    pf.line_spacing_rule = WD_LINE_SPACING.SINGLE
    pf.space_before = Pt(1.5)
    pf.space_after = Pt(1.5)
    pf.keep_with_next = True
    set_paragraph_shading(p, COLOR_GUIDE_BG_HEX, left_border_hex=COLOR_GUIDE_BORDER_HEX)
    r = p.add_run(f"[PANDUAN GDOCS — File: {file_ref} | Letak: {location_text} | {action_hint}]")
    set_run_font(r, "Times New Roman", 7.8, bold=True, italic=False, color=COLOR_GUIDE_TEXT)
    return p


def add_caption(doc: Document, text: str, space_after: float = 4.0):
    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    pf = p.paragraph_format
    pf.line_spacing_rule = WD_LINE_SPACING.SINGLE
    pf.space_before = Pt(2)
    pf.space_after = Pt(space_after)
    append_rich_text(p, text, base_size=9.5, base_color=COLOR_MUTED, base_italic=True)
    return p


def add_page_number_field(paragraph):
    r_pre = paragraph.add_run("Halaman ")
    set_run_font(r_pre, "Times New Roman", 9.5, color=COLOR_MUTED)
    fld_char1 = parse_xml(f'<w:fldChar {nsdecls("w")} w:fldCharType="begin"/>')
    instr = parse_xml(f'<w:instrText {nsdecls("w")} xml:space="preserve"> PAGE </w:instrText>')
    fld_char2 = parse_xml(f'<w:fldChar {nsdecls("w")} w:fldCharType="separate"/>')
    fld_char3 = parse_xml(f'<w:fldChar {nsdecls("w")} w:fldCharType="end"/>')
    run = paragraph.add_run()
    set_run_font(run, "Times New Roman", 9.5, color=COLOR_MUTED)
    run._r.append(fld_char1)
    run._r.append(instr)
    run._r.append(fld_char2)
    run._r.append(fld_char3)


def make_styled_table(doc: Document, headers: list[str], rows: list[list[str]], col_widths_cm: list[float], font_pt: float = 9.0, header_pt: float = 9.0, pad_v: int = 34, line_sp: float = 1.08, align_cols: list | None = None):
    table = doc.add_table(rows=1 + len(rows), cols=len(headers))
    set_table_borders(table)

    hdr_row = table.rows[0]
    mark_header_row(hdr_row)
    for c_idx, h_text in enumerate(headers):
        cell = hdr_row.cells[c_idx]
        cell.vertical_alignment = WD_ALIGN_VERTICAL.CENTER
        set_cell_shading(cell, COLOR_TEAL_HEX)
        set_cell_margins(cell, top=pad_v + 6, bottom=pad_v + 6, left=65, right=65)
        p = cell.paragraphs[0]
        p.alignment = WD_ALIGN_PARAGRAPH.CENTER if (align_cols and align_cols[c_idx] == WD_ALIGN_PARAGRAPH.CENTER) else WD_ALIGN_PARAGRAPH.LEFT
        p.paragraph_format.space_before = Pt(0)
        p.paragraph_format.space_after = Pt(0)
        p.paragraph_format.line_spacing_rule = WD_LINE_SPACING.SINGLE
        append_rich_text(p, h_text, base_size=header_pt, base_color=RGBColor(0xFF, 0xFF, 0xFF), base_bold=True)

    for r_idx, r_data in enumerate(rows):
        row = table.rows[r_idx + 1]
        prevent_row_split(row)
        bg = COLOR_STRIPE_HEX if r_idx % 2 == 1 else "FFFFFF"
        for c_idx, val in enumerate(r_data):
            cell = row.cells[c_idx]
            cell.vertical_alignment = WD_ALIGN_VERTICAL.CENTER
            set_cell_shading(cell, bg)
            set_cell_margins(cell, top=pad_v, bottom=pad_v, left=65, right=65)
            p = cell.paragraphs[0]
            p.alignment = align_cols[c_idx] if align_cols else WD_ALIGN_PARAGRAPH.LEFT
            p.paragraph_format.space_before = Pt(0)
            p.paragraph_format.space_after = Pt(0)
            p.paragraph_format.line_spacing_rule = WD_LINE_SPACING.MULTIPLE
            p.paragraph_format.line_spacing = line_sp
            append_rich_text(p, val, base_size=font_pt, base_color=COLOR_BODY)

    set_table_col_widths(table, col_widths_cm)
    if pad_v >= 20:
        sp = doc.add_paragraph()
        sp.paragraph_format.space_before = Pt(0)
        sp.paragraph_format.space_after = Pt(2)
        sp.paragraph_format.line_spacing_rule = WD_LINE_SPACING.SINGLE
    return table


def generate_placeholder_png(slot_label: str, route: str, desc: str, out_path: Path):
    """Create a crisp 16:9 placeholder PNG so Replace Image works natively in Word & Google Docs."""
    w, h = 1280, 720
    img = Image.new("RGB", (w, h), "#F8FAFC")
    draw = ImageDraw.Draw(img)

    # Outer dashed-style border
    margin = 16
    dash_len, gap_len = 22, 14
    x1, y1, x2, y2 = margin, margin, w - margin, h - margin
    for x in range(x1, x2, dash_len + gap_len):
        draw.line([(x, y1), (min(x + dash_len, x2), y1)], fill="#0F766E", width=5)
        draw.line([(x, y2), (min(x + dash_len, x2), y2)], fill="#0F766E", width=5)
    for y in range(y1, y2, dash_len + gap_len):
        draw.line([(x1, y), (x1, min(y + dash_len, y2))], fill="#0F766E", width=5)
        draw.line([(x2, y), (x2, min(y + dash_len, y2))], fill="#0F766E", width=5)

    # Subtle inner header pill
    draw.rounded_rectangle([w // 2 - 220, 175, w // 2 + 220, 232], radius=28, fill="#F0FDFA", outline="#0F766E", width=3)

    def load_font(size: int, bold: bool = False):
        candidates = [
            "C:\\Windows\\Fonts\\segoeuib.ttf" if bold else "C:\\Windows\\Fonts\\segoeui.ttf",
            "C:\\Windows\\Fonts\\arialbd.ttf" if bold else "C:\\Windows\\Fonts\\arial.ttf",
        ]
        for path in candidates:
            if os.path.exists(path):
                return ImageFont.truetype(path, size)
        return ImageFont.load_default()

    f_badge = load_font(28, bold=True)
    f_title = load_font(40, bold=True)
    f_sub = load_font(26, bold=False)
    f_hint = load_font(24, bold=True)

    draw.text((w // 2, 203), f"SLOT SCREENSHOT • {slot_label.upper()}", font=f_badge, fill="#0F766E", anchor="mm")
    draw.text((w // 2, 315), route, font=f_title, fill="#0F172A", anchor="mm")
    draw.text((w // 2, 388), desc[:78] + ("..." if len(desc) > 78 else ""), font=f_sub, fill="#475569", anchor="mm")

    draw.rounded_rectangle([w // 2 - 380, 470, w // 2 + 380, 540], radius=12, fill="#FEF9C3", outline="#D97706", width=2)
    draw.text((w // 2, 505), "Klik kanan: Replace image (Google Docs) / Change Picture (Word)", font=f_hint, fill="#92400E", anchor="mm")

    img.save(out_path, "PNG", optimize=True)


def add_code_block(doc: Document, title: str, code_text: str):
    lines = code_text.splitlines()
    assert len(lines) <= 10, f"Code block '{title}' exceeds 10 lines ({len(lines)} lines)!"

    p_lbl = doc.add_paragraph()
    p_lbl.alignment = WD_ALIGN_PARAGRAPH.LEFT
    p_lbl.paragraph_format.space_before = Pt(4)
    p_lbl.paragraph_format.space_after = Pt(1.5)
    p_lbl.paragraph_format.line_spacing_rule = WD_LINE_SPACING.SINGLE
    p_lbl.paragraph_format.keep_with_next = True
    append_rich_text(p_lbl, f"{title} ({len(lines)} baris)", base_size=9.5, base_color=COLOR_DARK, base_bold=True)

    tbl = doc.add_table(rows=1, cols=1)
    set_table_borders(tbl, color_hex=COLOR_BORDER_HEX, sz=6)
    row = tbl.rows[0]
    prevent_row_split(row)
    cell = row.cells[0]
    set_cell_shading(cell, COLOR_CODE_BG_HEX)
    set_cell_margins(cell, top=55, bottom=55, left=85, right=85)
    p = cell.paragraphs[0]
    p.alignment = WD_ALIGN_PARAGRAPH.LEFT
    p.paragraph_format.space_before = Pt(0)
    p.paragraph_format.space_after = Pt(0)
    p.paragraph_format.line_spacing_rule = WD_LINE_SPACING.SINGLE
    for idx, line in enumerate(lines):
        if idx > 0:
            p.add_run("\n")
        r = p.add_run(line)
        set_run_font(r, "Courier New", 10, bold=False, italic=False, color=RGBColor(0x0F, 0x17, 0x2A))
    set_table_col_widths(tbl, [PRINTABLE_WIDTH_CM])


def parse_md_table(lines: list[str]) -> tuple[list[str], list[list[str]]]:
    def split_row(raw: str) -> list[str]:
        return [c.strip() for c in raw.strip().strip("|").split("|")]

    headers = split_row(lines[0])
    rows = []
    for ln in lines[2:]:
        if ln.strip().startswith("|"):
            rows.append(split_row(ln))
    return headers, rows


def infer_col_widths(headers: list[str], section_id: str) -> tuple[list[float], float, list]:
    """Carefully tuned column widths summing exactly to 14.0 cm."""
    n = len(headers)
    if section_id == "C.2":
        return [5.2, 2.8, 2.8, 3.2], 8.6, [WD_ALIGN_PARAGRAPH.LEFT, WD_ALIGN_PARAGRAPH.CENTER, WD_ALIGN_PARAGRAPH.CENTER, WD_ALIGN_PARAGRAPH.CENTER]
    if section_id == "C.3":
        return [3.8, 3.2, 3.1, 3.9], 8.5, [WD_ALIGN_PARAGRAPH.LEFT] * 4
    if section_id == "D.3":
        return [3.2, 5.2, 5.6], 8.3, [WD_ALIGN_PARAGRAPH.LEFT] * 3
    if section_id == "D.4":
        return [2.7, 3.4, 2.6, 5.3], 8.4, [WD_ALIGN_PARAGRAPH.LEFT, WD_ALIGN_PARAGRAPH.LEFT, WD_ALIGN_PARAGRAPH.CENTER, WD_ALIGN_PARAGRAPH.LEFT]
    if section_id == "D.5":
        return [3.6, 3.4, 7.0], 8.5, [WD_ALIGN_PARAGRAPH.LEFT] * 3
    if section_id == "E" and n == 3:
        return [2.8, 3.4, 7.8], 8.5, [WD_ALIGN_PARAGRAPH.LEFT] * 3
    if section_id == "E" and n == 4:
        return [2.1, 3.4, 6.7, 1.8], 8.5, [WD_ALIGN_PARAGRAPH.LEFT, WD_ALIGN_PARAGRAPH.LEFT, WD_ALIGN_PARAGRAPH.LEFT, WD_ALIGN_PARAGRAPH.CENTER]
    if section_id == "F.1":
        return [2.9, 5.8, 5.3], 8.6, [WD_ALIGN_PARAGRAPH.LEFT] * 3
    w = round(PRINTABLE_WIDTH_CM / n, 2)
    widths = [w] * (n - 1) + [round(PRINTABLE_WIDTH_CM - w * (n - 1), 2)]
    return widths, 8.5, [WD_ALIGN_PARAGRAPH.LEFT] * n


def configure_document(doc: Document):
    sec = doc.sections[0]
    sec.page_width = Mm(210)
    sec.page_height = Mm(297)
    sec.left_margin = Cm(4.0)
    sec.top_margin = Cm(3.0)
    sec.right_margin = Cm(3.0)
    sec.bottom_margin = Cm(3.0)
    sec.header_distance = Cm(1.3)
    sec.footer_distance = Cm(1.3)

    # Subtle running header & footer
    hdr_p = sec.header.paragraphs[0]
    hdr_p.alignment = WD_ALIGN_PARAGRAPH.RIGHT
    r_hdr = hdr_p.add_run("SERBAI — Proposal Teknis Tech League 2026 (Draf Referensi Google Docs)")
    set_run_font(r_hdr, "Times New Roman", 8.5, italic=True, color=COLOR_MUTED)

    ftr_p = sec.footer.paragraphs[0]
    ftr_p.alignment = WD_ALIGN_PARAGRAPH.RIGHT
    add_page_number_field(ftr_p)

    # Configure Built-in Styles (for Google Docs Document Outline)
    normal = doc.styles["Normal"]
    normal.font.name = "Times New Roman"
    normal.font.size = Pt(12)
    normal.font.color.rgb = COLOR_BODY
    normal.paragraph_format.line_spacing_rule = WD_LINE_SPACING.MULTIPLE
    normal.paragraph_format.line_spacing = 1.5
    normal.paragraph_format.alignment = WD_ALIGN_PARAGRAPH.JUSTIFY

    h1 = doc.styles["Heading 1"]
    h1.font.name = "Times New Roman"
    h1.font.size = Pt(14)
    h1.font.bold = True
    h1.font.color.rgb = COLOR_DARK
    h1.paragraph_format.space_before = Pt(8)
    h1.paragraph_format.space_after = Pt(4)
    h1.paragraph_format.line_spacing_rule = WD_LINE_SPACING.SINGLE
    h1.paragraph_format.keep_with_next = True
    h1.paragraph_format.alignment = WD_ALIGN_PARAGRAPH.LEFT

    h2 = doc.styles["Heading 2"]
    h2.font.name = "Times New Roman"
    h2.font.size = Pt(12)
    h2.font.bold = True
    h2.font.color.rgb = COLOR_DARK
    h2.paragraph_format.space_before = Pt(7)
    h2.paragraph_format.space_after = Pt(2.5)
    h2.paragraph_format.line_spacing_rule = WD_LINE_SPACING.SINGLE
    h2.paragraph_format.keep_with_next = True
    h2.paragraph_format.alignment = WD_ALIGN_PARAGRAPH.LEFT


def add_heading(doc: Document, text: str, level: int = 1, page_break_before: bool = False):
    if page_break_before:
        doc.add_page_break()
    p = doc.add_heading(level=level)
    p.clear()
    pf = p.paragraph_format
    pf.keep_with_next = True
    pf.line_spacing_rule = WD_LINE_SPACING.SINGLE
    if level == 1:
        pf.space_before = Pt(2 if page_break_before else 9)
        pf.space_after = Pt(4)
        append_rich_text(p, text, base_size=14, base_color=COLOR_DARK, base_bold=True)
    else:
        pf.space_before = Pt(6)
        pf.space_after = Pt(2.5)
        append_rich_text(p, text, base_size=12, base_color=COLOR_DARK, base_bold=True)
    return p


def build_body_and_refs(doc: Document, md_text: str):
    # Split off Lampiran (## I. Lampiran)
    body_part, _appendix_part = md_text.split("## I. Lampiran", 1)
    lines = body_part.splitlines()

    current_section = ""
    i = 0
    while i < len(lines):
        raw = lines[i]
        s = raw.strip()

        # Skip markdown H1 title, blockquote cover note, and horizontal rules
        if not s or s == "---" or s.startswith("# ") or s.startswith("> "):
            i += 1
            continue

        # Heading 1 (Bab B - H)
        if s.startswith("## "):
            title = s[3:].strip()
            current_section = title.split(".")[0].strip()
            # Force clean page break before Daftar Pustaka (H) so it stays <= 1 page outside Isi!
            add_heading(doc, title, level=1, page_break_before=(current_section == "H"))
            i += 1
            continue

        # Heading 2 (C.1, D.1, etc.)
        if s.startswith("### "):
            title = s[4:].strip()
            current_section = title.split(" ")[0].strip()
            add_heading(doc, title, level=2)
            i += 1
            continue

        # Diagram marker
        if s.startswith("`[GDOCS_IMG:") and s.endswith("]`"):
            img_key = s[len("`[GDOCS_IMG:") : -2]
            img_path = GAMBAR_DIR / f"{img_key}.png"
            assert img_path.exists(), f"Missing diagram PNG: {img_path}"
            loc_map = {
                "01-arsitektur-sistem": ("Bab D.1 (Bagian Isi)", "Ganti dengan versi terbaru pasca-Flutter bila selesai; hapus baris kuning ini sebelum ekspor PDF"),
                "02-user-agent-workflow": ("Bab D.2 (Bagian Isi)", "Hapus baris kuning ini sebelum ekspor PDF"),
            }
            loc_txt, hint = loc_map.get(img_key, ("Bagian Isi", "Hapus baris kuning ini sebelum ekspor PDF"))
            add_guide_bar(doc, f"gambar/{img_key}.png", loc_txt, hint)
            p_img = doc.add_paragraph()
            p_img.alignment = WD_ALIGN_PARAGRAPH.CENTER
            p_img.paragraph_format.space_before = Pt(1)
            p_img.paragraph_format.space_after = Pt(1)
            p_img.paragraph_format.line_spacing_rule = WD_LINE_SPACING.SINGLE
            p_img.paragraph_format.keep_with_next = True
            p_img.add_run().add_picture(str(img_path), width=Cm(13.8))
            i += 1
            continue

        # Caption lines ("Gambar 1. ...")
        if re.match(r"^Gambar\s+\d+\.", s):
            add_caption(doc, s, space_after=4)
            i += 1
            continue

        # Markdown Table
        if s.startswith("|"):
            tbl_lines = []
            while i < len(lines) and lines[i].strip().startswith("|"):
                tbl_lines.append(lines[i])
                i += 1
            headers, rows = parse_md_table(tbl_lines)
            widths, fpt, aligns = infer_col_widths(headers, current_section)
            make_styled_table(doc, headers, rows, widths, font_pt=fpt, header_pt=fpt, pad_v=26, line_sp=1.06, align_cols=aligns)
            continue

        # Ordered list items
        if re.match(r"^\d+\.\s+", s):
            add_body_p(doc, s, space_after=2.0, line_spacing=1.5, size=11.0 if current_section == "H" else 12.0, left_indent_cm=0.55, first_line_cm=-0.55)
            i += 1
            continue

        # References [1] ... (compact single/1.15 spacing to fit neatly on 1 page)
        if re.match(r"^\[\d+\]\s+", s):
            add_body_p(doc, s, space_after=5.0, line_spacing=1.18, align=WD_ALIGN_PARAGRAPH.LEFT, size=10.5, left_indent_cm=0.7, first_line_cm=-0.7)
            i += 1
            continue

        # Regular paragraph — slightly tighter paragraph space to keep Bab B-G cleanly <= 10 pages
        add_body_p(doc, s, space_after=3.5, line_spacing=1.5, size=12.0)
        i += 1


def extract_code_blocks_from_md(md_text: str) -> list[tuple[str, str]]:
    """Extract the 3 verbatim code blocks from Lampiran 4."""
    _, app_part = md_text.split("## I. Lampiran", 1)
    pattern = re.compile(r"\*\*(Blok Kode \d+[^*]+(?:\*[^*]+\*[^*]*)*)\*\*\s*```php\s*(.*?)\s*```", re.DOTALL)
    # Simpler reliable extraction by splitting ```php
    blocks = []
    titles = [
        "Blok Kode 1 — Penjagaan Kuota Keras Maks. 5 Pending & HITL (AgentOrchestratorService.php)",
        "Blok Kode 2 — Idempotent Settlement QRIS dengan lockForUpdate() (PosPaymentService.php)",
        "Blok Kode 3 — Prompt Injection & Secret Exfiltration Guard (AgentOrchestratorService.php)",
    ]
    raw_codes = re.findall(r"```php\r?\n(.*?)\r?\n```", app_part, re.DOTALL)
    assert len(raw_codes) == 3, f"Expected 3 PHP code blocks in Lampiran, found {len(raw_codes)}"
    for title, code in zip(titles, raw_codes):
        blocks.append((title, code))
    return blocks


def build_appendix(doc: Document, md_text: str, tmp_dir: Path):
    """Build exact 5-page Appendix (Bab I) with zero analytical prose."""
    # ===== LAMPIRAN HALAMAN 1: Screenshot 1–3 =====
    add_heading(doc, "I. Lampiran", level=1, page_break_before=True)
    p_sub1 = doc.add_paragraph()
    p_sub1.paragraph_format.space_before = Pt(0)
    p_sub1.paragraph_format.space_after = Pt(2)
    p_sub1.paragraph_format.line_spacing_rule = WD_LINE_SPACING.SINGLE
    append_rich_text(p_sub1, "Lampiran 1 — Tangkapan Layar Utama Aplikasi (1/2)", base_size=11, base_color=COLOR_DARK, base_bold=True)

    for idx in range(3):
        slot_lbl, route, desc = SCREENSHOT_SLOTS[idx]
        ph_path = tmp_dir / f"placeholder_{idx + 1}.png"
        generate_placeholder_png(slot_lbl, route, desc, ph_path)
        add_guide_bar(doc, f"Screenshot {idx + 1} ({route})", "Lampiran Hlm. 1", "Ganti kotak dengan tangkapan layar aplikasi lalu hapus baris kuning ini")
        p_img = doc.add_paragraph()
        p_img.alignment = WD_ALIGN_PARAGRAPH.CENTER
        p_img.paragraph_format.space_before = Pt(0)
        p_img.paragraph_format.space_after = Pt(1)
        p_img.paragraph_format.line_spacing_rule = WD_LINE_SPACING.SINGLE
        p_img.paragraph_format.keep_with_next = True
        p_img.add_run().add_picture(str(ph_path), width=Cm(9.6))
        add_caption(doc, f"Gambar I.{idx + 1}. {desc}", space_after=2.5)

    # ===== LAMPIRAN HALAMAN 2: Screenshot 4–6 =====
    doc.add_page_break()
    p_sub2 = doc.add_paragraph()
    p_sub2.paragraph_format.space_before = Pt(0)
    p_sub2.paragraph_format.space_after = Pt(2)
    p_sub2.paragraph_format.line_spacing_rule = WD_LINE_SPACING.SINGLE
    append_rich_text(p_sub2, "Lampiran 1 — Tangkapan Layar Utama Aplikasi (2/2)", base_size=11, base_color=COLOR_DARK, base_bold=True)

    for idx in range(3, 6):
        slot_lbl, route, desc = SCREENSHOT_SLOTS[idx]
        ph_path = tmp_dir / f"placeholder_{idx + 1}.png"
        generate_placeholder_png(slot_lbl, route, desc, ph_path)
        add_guide_bar(doc, f"Screenshot {idx + 1} ({route})", "Lampiran Hlm. 2", "Ganti kotak dengan tangkapan layar aplikasi lalu hapus baris kuning ini")
        p_img = doc.add_paragraph()
        p_img.alignment = WD_ALIGN_PARAGRAPH.CENTER
        p_img.paragraph_format.space_before = Pt(0)
        p_img.paragraph_format.space_after = Pt(1)
        p_img.paragraph_format.line_spacing_rule = WD_LINE_SPACING.SINGLE
        p_img.paragraph_format.keep_with_next = True
        p_img.add_run().add_picture(str(ph_path), width=Cm(9.6))
        add_caption(doc, f"Gambar I.{idx + 1}. {desc}", space_after=2.5)

    # ===== LAMPIRAN HALAMAN 3: ERD 18 Tabel + Tabel Skema Kunci =====
    doc.add_page_break()
    p_sub3 = doc.add_paragraph()
    p_sub3.paragraph_format.space_before = Pt(0)
    p_sub3.paragraph_format.space_after = Pt(2)
    p_sub3.paragraph_format.line_spacing_rule = WD_LINE_SPACING.SINGLE
    append_rich_text(p_sub3, "Lampiran 2 — ERD 18 Tabel Domain UUID & Skema Kunci Basis Data", base_size=11, base_color=COLOR_DARK, base_bold=True)

    add_guide_bar(doc, "gambar/03-erd-18-tabel.png", "Lampiran Hlm. 3 (di atas tabel skema)", "Hapus baris kuning ini sebelum ekspor PDF")
    erd_path = GAMBAR_DIR / "03-erd-18-tabel.png"
    assert erd_path.exists(), f"Missing {erd_path}"
    p_erd = doc.add_paragraph()
    p_erd.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p_erd.paragraph_format.space_before = Pt(0)
    p_erd.paragraph_format.space_after = Pt(1)
    p_erd.paragraph_format.line_spacing_rule = WD_LINE_SPACING.SINGLE
    p_erd.paragraph_format.keep_with_next = True
    p_erd.add_run().add_picture(str(erd_path), width=Cm(11.6))
    add_caption(doc, "Gambar I.7. Entity Relationship Diagram (ERD) SERBAI — 18 Tabel Domain UUID.", space_after=2)

    schema_headers = ["No", "Klaster", "Nama Tabel", "PK / FK & Kolom Kritis"]
    schema_rows = [[r[0], r[1], f"`{r[2]}`", r[3]] for r in SCHEMA_SUMMARY_ROWS]
    make_styled_table(
        doc,
        schema_headers,
        schema_rows,
        [0.7, 1.6, 3.6, 8.1],
        font_pt=6.7,
        header_pt=7.0,
        pad_v=11,
        line_sp=0.98,
        align_cols=[WD_ALIGN_PARAGRAPH.CENTER, WD_ALIGN_PARAGRAPH.LEFT, WD_ALIGN_PARAGRAPH.LEFT, WD_ALIGN_PARAGRAPH.LEFT],
    )

    # ===== LAMPIRAN HALAMAN 4: Flowchart POS, Dual-Mode QRIS & Void =====
    doc.add_page_break()
    p_sub4 = doc.add_paragraph()
    p_sub4.paragraph_format.space_before = Pt(0)
    p_sub4.paragraph_format.space_after = Pt(2)
    p_sub4.paragraph_format.line_spacing_rule = WD_LINE_SPACING.SINGLE
    append_rich_text(p_sub4, "Lampiran 3 — Flowchart Operasional Kasir POS, Dual-Mode QRIS & Void", base_size=11, base_color=COLOR_DARK, base_bold=True)

    add_guide_bar(doc, "gambar/04-flowchart-pos-qris-void.png", "Lampiran Hlm. 4", "Hapus baris kuning ini sebelum ekspor PDF")
    fc_path = GAMBAR_DIR / "04-flowchart-pos-qris-void.png"
    assert fc_path.exists(), f"Missing {fc_path}"
    p_fc = doc.add_paragraph()
    p_fc.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p_fc.paragraph_format.space_before = Pt(2)
    p_fc.paragraph_format.space_after = Pt(2)
    p_fc.paragraph_format.line_spacing_rule = WD_LINE_SPACING.SINGLE
    p_fc.paragraph_format.keep_with_next = True
    p_fc.add_run().add_picture(str(fc_path), width=Cm(13.6))
    add_caption(doc, "Gambar I.8. Diagram alur operasional POS, Dual-Mode QRIS (idempotent settlement), buku kas, dan void.", space_after=2)

    # ===== LAMPIRAN HALAMAN 5: 3 Blok Kode Inti (<= 10 baris/blok, Courier New 10 pt) =====
    doc.add_page_break()
    p_sub5 = doc.add_paragraph()
    p_sub5.paragraph_format.space_before = Pt(0)
    p_sub5.paragraph_format.space_after = Pt(4)
    p_sub5.paragraph_format.line_spacing_rule = WD_LINE_SPACING.SINGLE
    append_rich_text(p_sub5, "Lampiran 4 — Potongan Kode Inti Sistem (Courier New 10 pt, maks. 10 baris/blok)", base_size=11, base_color=COLOR_DARK, base_bold=True)

    for title, code in extract_code_blocks_from_md(md_text):
        add_code_block(doc, title, code)


def main():
    md_text = MD_PATH.read_text(encoding="utf-8")
    doc = Document()
    configure_document(doc)
    build_body_and_refs(doc, md_text)

    with tempfile.TemporaryDirectory(prefix="serbai_proposal_") as tmp:
        build_appendix(doc, md_text, Path(tmp))
        doc.save(str(OUT_DOCX))

    size_kb = OUT_DOCX.stat().st_size / 1024
    print(f"OK generated {OUT_DOCX} ({size_kb:.1f} KB)")


if __name__ == "__main__":
    main()
