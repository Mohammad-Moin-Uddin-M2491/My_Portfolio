HOST ?= 127.0.0.1
PORT ?= 8000

.PHONY: serve
serve:
	@echo Portfolio is available at http://$(HOST):$(PORT)/
	@echo Press Ctrl+C to stop the server.
	@php -S $(HOST):$(PORT) -t . router.php
