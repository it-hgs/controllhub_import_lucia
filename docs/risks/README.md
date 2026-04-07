# DOME Risk Register

Dokumentasi risiko yang mungkin terjadi dalam sistem DOME.

## Risk Categories

| Category | Code | Description |
|----------|------|-------------|
| **Data** | DATA | Data integrity, loss, corruption |
| **Security** | SEC | Authentication, authorization, injection |
| **Performance** | PERF | Slow queries, timeout, memory |
| **Integration** | INT | SQL Server, external APIs |
| **Business** | BIZ | Business logic, compliance |
| **Infrastructure** | INFRA | Server, network, storage |

## Risk Matrix

| Likelihood ↓ / Impact → | Low | Medium | High | Critical |
|-------------------------|-----|--------|------|----------|
| **Very Likely** | 🟡 Medium | 🟠 High | 🔴 Critical | 🔴 Critical |
| **Likely** | 🟢 Low | 🟡 Medium | 🟠 High | 🔴 Critical |
| **Possible** | 🟢 Low | 🟡 Medium | 🟡 Medium | 🟠 High |
| **Unlikely** | 🟢 Low | 🟢 Low | 🟡 Medium | 🟡 Medium |

## Active Risks

| ID | Risk | Category | Likelihood | Impact | Level | Status |
|----|------|----------|------------|--------|-------|--------|
| R001 | [SQL Server Connection Timeout](risks/R001-sqlserver-timeout.md) | INT | Likely | High | 🟠 High | Mitigated |
| R002 | [Duplicate Invoice Sync](risks/R002-duplicate-invoice.md) | DATA | Possible | Critical | 🟠 High | Mitigated |
| R003 | [Gantungan Query Slow](risks/R003-gantungan-slow.md) | PERF | Very Likely | Medium | 🟡 Medium | Open |
| R004 | [Stock Data Stale](risks/R004-stock-stale.md) | DATA | Likely | Medium | 🟡 Medium | Accepted |
| R005 | [RCM Data Corruption](risks/R005-rcm-corruption.md) | DATA | Unlikely | Critical | 🟡 Medium | Mitigated |

## Risk Details

→ Lihat folder `risks/` untuk detail masing-masing risiko.

## Risk Status

| Status | Description |
|--------|-------------|
| **Open** | Risiko belum ditangani |
| **Mitigated** | Ada mitigasi, tapi risiko masih ada |
| **Accepted** | Risiko diterima, tidak perlu action |
| **Closed** | Risiko sudah tidak relevan |

## Review Schedule

- **Monthly**: Review semua High/Critical risks
- **Quarterly**: Review all risks + update matrix
- **On Change**: Review affected risks saat ada perubahan besar

## Related

- [CHANGELOG](../CHANGELOG.md) - History perubahan
- [Archive](../archive/README.md) - Dokumentasi deprecated
- [Database Schema](../database-schema.md) - Schema reference
