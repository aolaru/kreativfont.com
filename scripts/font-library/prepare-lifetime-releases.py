#!/usr/bin/env python3
"""Prepare private individual Pro packages; never changes the source archives."""
import argparse
import hashlib
import io
import zipfile
from pathlib import Path
from xml.sax.saxutils import escape

import pdfplumber
from reportlab.lib import colors
from reportlab.lib.enums import TA_LEFT
from reportlab.lib.styles import ParagraphStyle, getSampleStyleSheet
from reportlab.platypus import KeepTogether, PageBreak, Paragraph, SimpleDocTemplate, Spacer

ROOT = Path(__file__).resolve().parents[2]
LICENSE = ROOT / 'licenses/kreativ-font-pro-lifetime.txt'
STYLES = getSampleStyleSheet()
TITLE = ParagraphStyle('KreativTitle', parent=STYLES['Title'], fontName='Helvetica-Bold', fontSize=19, leading=24, alignment=TA_LEFT, textColor=colors.HexColor('#263321'), spaceAfter=12)
HEADING = ParagraphStyle('KreativHeading', parent=STYLES['Heading2'], fontName='Helvetica-Bold', fontSize=10, leading=14, spaceBefore=10, spaceAfter=4, textColor=colors.HexColor('#496a36'))
BODY = ParagraphStyle('KreativBody', parent=STYLES['BodyText'], fontName='Helvetica', fontSize=9.5, leading=14, spaceAfter=5)


def make_pdf(story, title):
    out = io.BytesIO()
    doc = SimpleDocTemplate(out, pagesize=(595, 842), leftMargin=54, rightMargin=54, topMargin=46, bottomMargin=48, title=title, author='Kreativ Font')
    def footer(canvas, document):
        canvas.setFont('Helvetica', 8)
        canvas.setFillColor(colors.HexColor('#72806c'))
        canvas.drawString(54, 27, 'Kreativ Font Pro')
        canvas.drawRightString(541, 27, str(document.page))
    doc.build(story, onFirstPage=footer, onLaterPages=footer)
    return out.getvalue()


def license_pdf():
    sections = LICENSE.read_text(encoding='utf-8').split('\n\n')
    story = [Paragraph('Kreativ Font Pro<br/>Lifetime Font License', TITLE), Paragraph('Pro edition | 10 December 2026', BODY), Spacer(1, 8)]
    for section in sections[1:]:
        lines = section.strip().splitlines()
        if lines[0] == 'WEBFONTS':
            story.append(PageBreak())
        story.append(KeepTogether([Paragraph(escape(lines[0]), HEADING), Paragraph(escape(' '.join(lines[1:])), BODY)]))
    return make_pdf(story, 'Kreativ Font Pro Lifetime Font License')


def andrei_manual(original):
    with pdfplumber.open(io.BytesIO(original)) as pdf:
        pages = [p.extract_text().splitlines() for p in pdf.pages]
    story = []
    for number, lines in enumerate(pages):
        if number: story.append(PageBreak())
        for line in lines:
            if line.startswith(('KREATIV FONT FOUNDRY /', 'MANUAL / VERSION', 'info@kreativfont.com /')):
                continue
            if line.startswith('Use your downloaded fonts after membership ends'):
                line = 'Use your downloaded fonts under the lifetime Pro license.'
            if line.startswith('Active membership is required for member downloads.'):
                line = 'Re-downloads and future Pro releases are included in your one-time purchase.'
            story.append(Paragraph(escape(line), BODY))
    return make_pdf(story, 'Andrei Pro 2.0 Installation and Use')


def save_zip(path, entries):
    path.parent.mkdir(parents=True, exist_ok=True)
    with zipfile.ZipFile(path, 'w', compression=zipfile.ZIP_DEFLATED) as out:
        for name, data in entries.items():
            out.writestr(name, data)


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('--originals', required=True, type=Path)
    parser.add_argument('--andrei', required=True, type=Path)
    parser.add_argument('--output', required=True, type=Path)
    args = parser.parse_args()
    license_text, license_document = LICENSE.read_bytes(), license_pdf()
    args.output.mkdir(parents=True, exist_ok=True)
    (args.output / 'Kreativ-Font-Pro-Lifetime-License.pdf').write_bytes(license_document)
    with zipfile.ZipFile(args.originals) as source:
        for name in source.namelist():
            if not name.startswith('packages/') or not name.endswith('.zip'): continue
            with zipfile.ZipFile(io.BytesIO(source.read(name))) as family:
                entries = {item.filename: family.read(item) for item in family.infolist() if not item.is_dir()}
            notice = b'KREATIV FONT PRO LIFETIME EDITION\nFor fonts obtained through Pro, see KREATIV-FONT-PRO-LICENSE.txt or .pdf. These terms supersede conflicting legacy package notices for this Pro copy; earlier licenses remain valid for earlier downloads.\n\n'
            for entry in list(entries):
                if Path(entry).name.lower() == 'readme_first.txt': entries[entry] = notice + entries[entry]
            if Path(name).name == 'andrei-lite-2-0.zip':
                old = b'Free commercial static-design use for one user on up to two devices. Upgrade to Pro for the complete family; no live webfont rights are included.'
                assert old in entries['README.txt']
                entries['README.txt'] = entries['README.txt'].replace(old, b'This Pro edition is licensed under the included lifetime Pro license. The Lite package contains desktop fonts only; no webfont files are supplied.')
                entries['LICENSE.txt'], entries['LICENSE.pdf'] = license_text, license_document
            entries['KREATIV-FONT-PRO-LICENSE.txt'] = license_text
            entries['KREATIV-FONT-PRO-LICENSE.pdf'] = license_document
            if Path(name).name == 'andrei-lite-2-0.zip':
                entries['SHA256SUMS.txt'] = ''.join(f'{hashlib.sha256(data).hexdigest()}  {item}\n' for item, data in sorted(entries.items()) if item != 'SHA256SUMS.txt').encode('utf-8')
            save_zip(args.output / Path(name).name, entries)
    with zipfile.ZipFile(args.andrei) as source:
        entries = {item.filename: source.read(item) for item in source.infolist() if not item.is_dir()}
    prefix = 'Andrei-Pro-2.0/'
    entries[prefix + 'LICENSE.txt'] = license_text
    entries[prefix + 'LICENSE.pdf'] = license_document
    entries[prefix + 'MANUAL.pdf'] = andrei_manual(entries[prefix + 'MANUAL.pdf'])
    readme = entries[prefix + 'README.txt'].decode('utf-8')
    start = readme.index('AFTER MEMBERSHIP ENDS')
    end = readme.index('INSTALLATION', start)
    replacement = ('LIFETIME PRO ACCESS\nYour one-time Pro purchase includes ongoing access to downloads, re-downloads,\nfuture fonts and products. Keep your purchase record and backups. See LICENSE.txt\nor LICENSE.pdf for the full terms. Earlier licenses continue to cover their original use.\n\n')
    readme = readme[:start] + replacement + readme[end:]
    readme = readme.replace('Exclusive download for active Kreativ Font Pro members.', 'Exclusive download for Kreativ Font Pro lifetime buyers.')
    entries[prefix + 'README.txt'] = readme.encode('utf-8')
    entries[prefix + 'SHA256SUMS.txt'] = ''.join(f'{hashlib.sha256(data).hexdigest()}  {name[len(prefix):]}\n' for name, data in sorted(entries.items()) if name != prefix + 'SHA256SUMS.txt').encode('utf-8')
    save_zip(args.output / 'Andrei-Pro-2.0-Lifetime.zip', entries)
    print(f'Prepared {len(list(args.output.glob("*.zip")))} private individual packages in {args.output}')

if __name__ == '__main__': main()
