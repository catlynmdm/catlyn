---
title: API
description: "The Catlyn workspace JSON API at {base}/api/v1: classes, listings with filters, objects, saved views, jobs and completeness, described in OpenAPI 3.1."
---

# API

Everything the workspace does goes through a JSON API at `{base}/api/v1`, for example `/app/api/v1`. It covers classes and their schemas, listings with filters, objects, saved views, jobs, completeness, the dashboard and search.

The full reference is an OpenAPI 3.1 file: [download openapi.yaml](pathname:///bundles/workspace/openapi.yaml). Load it into Swagger UI, Redoc or your HTTP client. A test in the bundle fails when a route is added without being documented, so the file stays complete.

## Authentication

The API uses the workspace session: sign in first, through the workspace's login page, and send the session cookie. Every write (`POST`, `PUT`, `PATCH`, `DELETE`) also needs the `x-catlyn-csrf-token` header with the token the workspace page carries.

Every endpoint enforces the same permissions as the UI: workspace permissions, folder rights and language rights.
