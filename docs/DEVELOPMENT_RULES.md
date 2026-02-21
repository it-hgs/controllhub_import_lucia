# Development Rules - Dome Project

## ⚠️ ATURAN WAJIB UNTUK AI & DEVELOPER

```
╔═══════════════════════════════════════════════════════════════════════════╗
║                                                                            ║
║   🚨 BACA INI SEBELUM CODING APAPUN! 🚨                                   ║
║                                                                            ║
║   Urutan development WAJIB:                                               ║
║   1. PLANNING → 2. DOCUMENT → 3. REVIEW → 4. MIGRATE → 5. CODE           ║
║                                                                            ║
╚═══════════════════════════════════════════════════════════════════════════╝
```

---

## 📋 Development Workflow

### Phase 1: PLANNING (Wajib Ada Dulu!)

```
┌─────────────────────────────────────────────────────────────┐
│                    PLANNING PHASE                            │
├─────────────────────────────────────────────────────────────┤
│                                                              │
│  1. Definisikan SCOPE                                        │
│     - Apa yang termasuk dalam fitur/modul ini?              │
│     - Apa yang TIDAK termasuk?                              │
│                                                              │
│  2. Definisikan ENTITIES                                     │
│     - Model/tabel apa saja yang dibutuhkan?                 │
│     - Relasi antar entity?                                   │
│                                                              │
│  3. Definisikan BUSINESS RULES                               │
│     - Validasi apa yang berlaku?                            │
│     - Workflow/status apa saja?                             │
│                                                              │
│  4. Definisikan UI/UX FLOW                                   │
│     - Halaman apa saja?                                      │
│     - User journey?                                          │
│                                                              │
│  5. Definisikan INTEGRATIONS                                 │
│     - Modul mana yang terkoneksi?                           │
│     - Events/Contracts apa yang dibutuhkan?                 │
│                                                              │
└─────────────────────────────────────────────────────────────┘
```

### Phase 2: DOCUMENT

- Buat file `docs/modules/{MODULE_NAME}_PLANNING.md`
- Dokumentasikan semua hasil planning
- Include: ERD, Flow diagrams, API specs

### Phase 3: REVIEW

- User harus review dan approve planning
- Jika ada perubahan, update document dulu
- JANGAN lanjut ke Phase 4 sebelum approved

### Phase 4: MIGRATE

- Buat migration files sesuai planning
- **MINTA IZIN USER** sebelum jalankan migration
- Jalankan migration HANYA setelah user approve
- Verify schema sudah benar

### Phase 5: CODE

- Buat Models
- Buat Services
- Buat Filament Resources
- Buat Tests

---

## ❌ DILARANG (AI & Developer)

1. **JANGAN** langsung buat migration tanpa planning document
2. **JANGAN** jalankan migration tanpa izin user (MINTA APPROVAL DULU!)
3. **JANGAN** langsung buat model tanpa migration
4. **JANGAN** skip documentation
5. **JANGAN** campur kode antar modul yang terisolasi
6. **JANGAN** hardcode, gunakan config
7. **JANGAN** buat query tanpa index consideration

---

## ✅ CHECKLIST SEBELUM CODING

### Untuk Fitur/Modul Baru:

- [ ] Planning document sudah dibuat
- [ ] User sudah review dan approve planning
- [ ] ERD/schema sudah final
- [ ] Business rules sudah jelas
- [ ] Migration file sudah dibuat (belum dijalankan)
- [ ] User sudah approve untuk jalankan migration
- [ ] Migration sudah dijalankan dengan sukses
- [ ] Schema sudah terverifikasi sesuai planning
- [ ] Baru mulai coding

### Untuk Perubahan Existing:

- [ ] Cek impact ke modul lain
- [ ] Update documentation jika perlu
- [ ] Buat migration jika ada schema change
- [ ] Minta izin user sebelum jalankan migration
- [ ] Jalankan migration (setelah diapprove)
- [ ] Test setelah perubahan

---

## 📁 Struktur Documentation

```
docs/
├── MODULAR_ARCHITECTURE.md      # Arsitektur modular
├── DEVELOPMENT_RULES.md         # File ini
├── DATABASE_TABLES.md           # Schema existing
├── modules/
│   ├── BALANCE_SHEET_MODULE.md  # Overview modul
│   └── BALANCE_SHEET_PLANNING.md # Planning detail
└── ...
```

---

## 🏷️ Commit Message Convention

```
[MODULE] TYPE: Description

Examples:
[BalanceSheet] PLAN: Add planning document
[BalanceSheet] MIGRATE: Create COA tables
[BalanceSheet] FEAT: Add JournalEntry model
[BalanceSheet] FIX: Fix balance calculation
[SO] REFACTOR: Simplify stock validation
```

---

## 📝 Planning Document Template

Setiap modul baru WAJIB punya planning document dengan struktur:

```markdown
# {Module Name} Planning

## 1. Overview
## 2. Scope (In/Out)
## 3. Entities & ERD
## 4. Business Rules
## 5. Database Schema (Detail)
## 6. API/Service Contracts
## 7. UI/UX Flow
## 8. Integration Points
## 9. Migration Plan
## 10. Implementation Phases
```

---

## 🔄 Version

| Date | Version | Changes |
|------|---------|---------|
| 2026-02-02 | 1.0.0 | Initial rules |

