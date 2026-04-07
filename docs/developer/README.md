# Developer Panel Documentation

## Overview

Panel untuk dokumentasi internal, ERD, dan debugging tools.

| Info | Value |
|------|-------|
| **Path** | `/developer` |
| **Brand** | DOME Docs |
| **Color** | Amber |
| **Purpose** | Internal documentation |

## Navigation Structure

```
🏠 Documentation Dashboard
│
├── 📚 Documentation
│   ├── Concepts - Architecture concepts
│   ├── Workflows - Business workflows
│   └── ERDs - Entity Relationship Diagrams
│
└── 🗄️ Database
    ├── Tables - Table documentation
    └── Modules - Module inspection
```

## Quick Links

| Document | Description |
|----------|-------------|
| [Panel Structure](panel-structure.md) | Detail struktur panel Developer |

## Features

### 📚 Concepts

Dokumentasi arsitektur dan konsep-konsep sistem.

| Feature | Description |
|---------|-------------|
| List View | List semua concepts |
| Detail View | View concept dengan markdown |
| CRUD | Create/edit concepts |

### 📋 Workflows

Dokumentasi business workflows dengan steps.

| Feature | Description |
|---------|-------------|
| List View | List semua workflows |
| Flow View | View workflow dengan steps |
| Validations | List validation rules |

### 📊 ERDs

Entity Relationship Diagrams dengan Mermaid.

| Feature | Description |
|---------|-------------|
| List View | List semua ERDs |
| Diagram View | Render Mermaid diagram |
| DBML Export | Export ke DBML format |

### 🗄️ Tables

Dokumentasi tabel database.

| Feature | Description |
|---------|-------------|
| List View | List semua tabel |
| Detail View | Columns, relationships |
| Connection info | MySQL/SQL Server |

### 🔧 Module Detail

Inspect classes dan modules.

| Feature | Description |
|---------|-------------|
| Class info | Methods, properties |
| Dependencies | Used classes |
| File location | Path to file |

---

## Access Control

| Role | Access |
|------|--------|
| Developer | Full access |
| Super Admin | Full access |
| Others | No access |

---

**Last Updated:** April 2026
