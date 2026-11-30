#!/usr/bin/env bash
# สร้างชุดไฟล์พร้อมติดตั้งลงเซิร์ฟเวอร์จริง -> deploy/dist/admission/ และ deploy/dist/admission-<เวอร์ชัน>-b<บิลด์>.zip (+ .sha256)
# ใช้: bash deploy/build.sh      (ต้องมี rsync, zip, php) · ตัวแปรเสริม: BUILD_NUMBER=<เลข> DIST_DIR=<โฟลเดอร์ปลายทาง>
# ชุดที่ได้ไม่มี tests/, config/config.php (ค่าของเครื่องทดสอบ/คีย์เข้ารหัส), ไฟล์ใน storage/ ของเครื่องนี้, deploy/dist และไฟล์ชั่วคราว
# เกณฑ์เลขเวอร์ชัน/หมายเลขบิลด์ดู VERSIONING.md (แนวทางจากระบบเงินเดือน Payroll-System)
set -euo pipefail
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DIST="${DIST_DIR:-$ROOT/deploy/dist}"; OUT="$DIST/admission"
VERSION="$(tr -d '[:space:]' < "$ROOT/VERSION")"
echo "$VERSION" | grep -Eq '^[0-9]+\.[0-9]+\.[0-9]+$' || { echo "รูปแบบ VERSION ต้องเป็น MAJOR.MINOR.PATCH (เช่น 1.2.3)" >&2; exit 1; }
# หมายเลขบิลด์ = จำนวนคอมมิตสะสม (สร้างอัตโนมัติ ห้ามแก้มือ) — clone แบบตื้น (--depth) จะนับได้น้อยกว่าจริง ให้ fetch ประวัติเต็มก่อนสร้างชุดจริง
BUILD="${BUILD_NUMBER:-$(git -C "$ROOT" rev-list --count HEAD 2>/dev/null || echo 0)}"
echo "$BUILD" | grep -Eq '^[0-9]+$' || { echo "BUILD_NUMBER ต้องเป็นตัวเลข" >&2; exit 1; }
COMMIT="$(git -C "$ROOT" rev-parse --short HEAD 2>/dev/null || echo '')"
ZIP="$DIST/admission-$VERSION-b$BUILD.zip"
for c in rsync zip php; do command -v "$c" >/dev/null || { echo "ต้องติดตั้ง $c ก่อน" >&2; exit 1; }; done
# ตรวจไวยากรณ์ PHP ทุกไฟล์ก่อนสร้างชุด
while IFS= read -r f; do php -l "$f" >/dev/null || { echo "ไวยากรณ์ PHP ผิด: $f" >&2; exit 1; }; done < <(cd "$ROOT" && find . -name '*.php' -not -path './tests/*' -not -path './deploy/dist/*' -not -path './config/config.php' | sort)
rm -rf "$OUT" "$ZIP" "$ZIP.sha256"; mkdir -p "$OUT"
rsync -a \
  --exclude='/tests/' --exclude='/deploy/dist/' --exclude='/config/config.php' \
  --exclude='/storage/uploads/*' --exclude='/storage/backups/' --exclude='/storage/promo/' --exclude='/storage/*.log' --exclude='/storage/*.json' \
  --exclude='/storage/install.lock' --exclude='/storage/install_code.txt' --exclude='/version.json' \
  --exclude='.git' --exclude='.DS_Store' --exclude='node_modules' --exclude='*.swp' \
  "$ROOT/" "$OUT/"
mkdir -p "$OUT/storage/uploads"
printf '{"version":"%s","build":%s,"commit":"%s","built_at":"%s"}\n' "$VERSION" "$BUILD" "$COMMIT" "$(date +%Y-%m-%d)" > "$OUT/version.json"
(cd "$DIST" && zip -qr "$(basename "$ZIP")" admission && sha256sum "$(basename "$ZIP")" > "$(basename "$ZIP").sha256")
echo "สร้างแล้ว: $ZIP (เวอร์ชัน $VERSION บิลด์ $BUILD)"
