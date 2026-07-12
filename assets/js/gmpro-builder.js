(function () {
  "use strict";

  const data = window.GMProData || {};
  const strings = data.strings || {};

  initBuilders();
  initStatsBulkActions();

  function initBuilders() {
    const builders = document.querySelectorAll(".gmpro-builder");

    builders.forEach((builder) => {
      const input = builder.querySelector(
        ".gmpro-file-input, .gmpro-file-input-theme",
      );
      const dropzone = builder.querySelector(".gmpro-dropzone");
      const framesWrap = builder.querySelector(".gmpro-frames-wrap");
      const framesTitle = builder.querySelector(".gmpro-frames-title");
      const framesContainer = builder.querySelector(".gmpro-frames");
      const prevBtn = builder.querySelector(".gmpro-frames-prev");
      const nextBtn = builder.querySelector(".gmpro-frames-next");
      const sliderControls = builder.querySelector(
        ".gmpro-frames-slider-controls",
      );
      const generateBtn = builder.querySelector(".gmpro-generate-btn");
      const clearBtn = builder.querySelector(".gmpro-clear-btn");
      const statusEl = builder.querySelector(".gmpro-status");
      const resultEl = builder.querySelector(".gmpro-result");

      let items = [];
      let dragId = null;
      let isPointerDragging = false;
      let pointerStartX = 0;
      let pointerStartScrollLeft = 0;
      let pointerMoved = false;

      if (
        !input ||
        !framesWrap ||
        !framesContainer ||
        !generateBtn ||
        !statusEl ||
        !resultEl
      ) {
        return;
      }

      syncLayoutUi();
      bindSliderControls();
      bindSliderDragScroll();

      if (dropzone) {
        dropzone.addEventListener("click", (event) => {
          event.preventDefault();
          input.click();
        });

        dropzone.addEventListener("dragover", (event) => {
          event.preventDefault();
          dropzone.classList.add("is-dragover");
        });

        dropzone.addEventListener("dragleave", () => {
          dropzone.classList.remove("is-dragover");
        });

        dropzone.addEventListener("drop", async (event) => {
          event.preventDefault();
          dropzone.classList.remove("is-dragover");

          const droppedFiles = Array.from(event.dataTransfer?.files || []);
          await handleSelectedFiles(droppedFiles);
        });

        dropzone.addEventListener("keydown", (event) => {
          if (event.key === "Enter" || event.key === " ") {
            event.preventDefault();
            input.click();
          }
        });
      }

      input.addEventListener("change", async (event) => {
        const selected = Array.from(event.target.files || []);
        await handleSelectedFiles(selected);
        input.value = "";
      });

      if (clearBtn) {
        clearBtn.addEventListener("click", async () => {
          clearBtn.disabled = true;
          generateBtn.disabled = true;

          try {
            await clearBuilderItems();
            setStatus("");
          } catch (error) {
            setStatus(error.message || strings.generic_error || "Error");
          } finally {
            clearBtn.disabled = false;
            generateBtn.disabled = false;
            syncLayoutUi();
          }
        });
      }

      generateBtn.addEventListener("click", async () => {
        if (items.length < 2) {
          setStatus(strings.upload_first || "Upload at least two images.");
          return;
        }

        if (
          (data.uploadMode || "generate") === "immediate" &&
          items.some((item) => !item.tempToken || !item.tempSignature)
        ) {
          setStatus(
            strings.invalid_temp_token_error ||
              "One or more uploaded temporary files are invalid or no longer available.",
          );
          return;
        }

        generateBtn.disabled = true;

        if (clearBtn) {
          clearBtn.disabled = true;
        }

        setStatus(strings.processing || "Processing...");
        resultEl.innerHTML = "";

        try {
          const captchaToken = await getCaptchaToken("gmpro_generate");

          let responseText;

          if ((data.uploadMode || "generate") === "immediate") {
            const formData = new FormData();

            formData.append("action", "gmpro_generate");
            formData.append("nonce", data.nonce || "");

            if (captchaToken) {
              formData.append("captcha_token", captchaToken);
            }

            items.forEach((item) => {
              formData.append("temp_tokens[]", item.tempToken || "");
              formData.append("temp_signatures[]", item.tempSignature || "");
              formData.append("intervals[]", String(item.interval));
            });

            responseText = await fetchFormData(formData, data.ajaxUrl);
          } else {
            responseText = await uploadGenerateWithProgress({
              items,
              nonce: data.nonce || "",
              captchaToken,
              ajaxUrl: data.ajaxUrl,
              onProgress: (loaded, total) => {
                updateFileProgress(items, loaded, total);
                setStatus(strings.uploading || "Uploading...");
                renderFrames();
              },
            });
          }

          const json = JSON.parse(responseText);

          if (!json || !json.success || !json.data) {
            throw new Error(
              json && json.data && json.data.message
                ? json.data.message
                : strings.generation_error || "GIF generation failed.",
            );
          }

          const url = String(json.data.download_url || "");

          if (!url) {
            throw new Error(
              strings.generation_error || "GIF generation failed.",
            );
          }

          setAllProgressComplete(items);
          renderFrames();

          const text = strings.download_gif || "Download GIF";
          const previewAlt =
            strings.result_preview_alt || "Generated GIF preview";

          resultEl.innerHTML = `<div class="gmpro-result-preview-wrap">
            <img class="gmpro-result-preview" src="${escapeHtml(
              url,
            )}" alt="${escapeHtml(previewAlt)}">
          </div>
          <p>
            <a class="button button-secondary" href="${escapeHtml(
              url,
            )}" download>${escapeHtml(text)}</a>
          </p>`;

          setStatus("");
        } catch (error) {
          setStatus(
            error.message ||
              strings.generation_error ||
              "GIF generation failed.",
          );
        } finally {
          generateBtn.disabled = false;

          if (clearBtn) {
            clearBtn.disabled = false;
          }

          syncLayoutUi();
        }
      });

      async function handleSelectedFiles(selected) {
        if (!Array.isArray(selected) || selected.length === 0) {
          return;
        }

        const maxImages = Number(data.maxImages || 10);
        const totalAfterAdd = items.length + selected.length;

        if (totalAfterAdd > maxImages) {
          setStatus(getMaxFilesErrorMessage(maxImages));
          return;
        }

        for (const file of selected) {
          const ext = (file.name.split(".").pop() || "").toLowerCase();
          const mimeType = String(file.type || "").toLowerCase();

          const extAllowed =
            Array.isArray(data.allowedFormats) &&
            data.allowedFormats.includes(ext);

          const mimeAllowed =
            Array.isArray(data.allowedMimeTypes) &&
            data.allowedMimeTypes.includes(mimeType);

          if (!extAllowed && mimeType && !mimeAllowed) {
            setStatus(
              strings.allowed_types_error ||
                "One or more files have an invalid format.",
            );
            return;
          }

          if (!extAllowed && !mimeType) {
            setStatus(
              strings.allowed_types_error ||
                "One or more files have an invalid format.",
            );
            return;
          }

          if (file.size > Number(data.maxFileSize || 0)) {
            setStatus(
              strings.max_file_size_error ||
                "One or more files exceed the maximum file size.",
            );
            return;
          }
        }

        const minInterval = getMinInterval();
        const maxInterval = getMaxInterval();
        const defaultInterval = getDefaultInterval();

        const newItems = selected.map((file, index) => ({
          id: `${Date.now()}-${index}-${Math.random()}`,
          file,
          previewUrl: URL.createObjectURL(file),
          interval: Math.max(
            minInterval,
            Math.min(maxInterval, defaultInterval),
          ),
          progress: 0,
          tempToken: "",
          tempSignature: "",
        }));

        items = items.concat(newItems);
        renderFrames();

        if (
          (data.uploadMode || "generate") === "immediate" &&
          newItems.length > 0
        ) {
          setStatus(strings.uploading || "Uploading...");

          try {
            const captchaToken = await getCaptchaToken("gmpro_upload_temp");

            const responseText = await uploadTempWithProgress({
              items: newItems,
              nonce: data.nonce || "",
              captchaToken,
              ajaxUrl: data.ajaxUrl,
              onProgress: (loaded, total) => {
                updateFileProgress(newItems, loaded, total);
                renderFrames();
              },
            });

            const json = JSON.parse(responseText);

            if (
              !json ||
              !json.success ||
              !json.data ||
              !Array.isArray(json.data.files) ||
              json.data.files.length !== newItems.length
            ) {
              throw new Error(
                json &&
                  json.data &&
                  typeof json.data.message === "string" &&
                  json.data.message.trim()
                  ? json.data.message.trim()
                  : strings.upload_temp_failed ||
                      "Image upload failed. Please try again.",
              );
            }

            json.data.files.forEach((fileRow, index) => {
              const tempToken = String(fileRow.token || "");
              const tempSignature = String(fileRow.signature || "");

              if (!tempToken || !tempSignature || !newItems[index]) {
                throw new Error(
                  strings.upload_temp_failed ||
                    "Image upload failed. Please try again.",
                );
              }

              newItems[index].tempToken = tempToken;
              newItems[index].tempSignature = tempSignature;
              newItems[index].progress = 100;
            });

            renderFrames();
            setStatus("");
          } catch (error) {
            newItems.forEach((item) => {
              if (item.previewUrl) {
                URL.revokeObjectURL(item.previewUrl);
              }
            });

            const failedIds = new Set(newItems.map((item) => item.id));

            items = items.filter((item) => !failedIds.has(item.id));

            renderFrames();

            setStatus(
              error.message ||
                strings.upload_temp_failed ||
                "Image upload failed. Please try again.",
            );
          }
        } else {
          setStatus("");
        }
      }

      async function clearBuilderItems() {
        const tempItems = items.filter(
          (item) => item.tempToken && item.tempSignature,
        );

        if (tempItems.length > 0) {
          const formData = new FormData();

          formData.append("action", "gmpro_clear_temp");
          formData.append("nonce", data.nonce || "");

          tempItems.forEach((item) => {
            formData.append("temp_tokens[]", item.tempToken || "");
            formData.append("temp_signatures[]", item.tempSignature || "");
          });

          const responseText = await fetchFormData(formData, data.ajaxUrl);

          const json = JSON.parse(responseText);

          if (!json || json.success === false) {
            throw new Error(
              (json && json.data && json.data.message) ||
                strings.generic_error ||
                "Error",
            );
          }
        }

        revokePreviewUrls(items);
        resetBuilderState();
      }

      function resetBuilderState() {
        items = [];
        dragId = null;
        resultEl.innerHTML = "";
        statusEl.textContent = "";
        input.value = "";
        renderFrames();
      }

      function revokePreviewUrls(sourceItems) {
        sourceItems.forEach((item) => {
          if (item.previewUrl) {
            URL.revokeObjectURL(item.previewUrl);
          }
        });
      }

      function renderFrames() {
        const previousScrollLeft = framesContainer.scrollLeft;

        framesContainer.innerHTML = "";

        items.forEach((item, index) => {
          const frame = document.createElement("div");

          frame.className = "gmpro-frame";
          frame.draggable = true;
          frame.dataset.id = item.id;

          frame.addEventListener("dragstart", (event) => {
            dragId = item.id;
            frame.classList.add("is-dragging");

            if (event.dataTransfer) {
              event.dataTransfer.effectAllowed = "move";
              event.dataTransfer.setData("text/plain", item.id);
            }
          });

          frame.addEventListener("dragend", () => {
            dragId = null;
            clearDragStates();
          });

          frame.addEventListener("dragover", (event) => {
            event.preventDefault();
            event.stopPropagation();

            if (!dragId || dragId === item.id) {
              return;
            }

            if (event.dataTransfer) {
              event.dataTransfer.dropEffect = "move";
            }

            updateDropIndicators(frame, event);
          });

          frame.addEventListener("dragleave", (event) => {
            if (!frame.contains(event.relatedTarget)) {
              frame.classList.remove("gmpro-drop-before", "gmpro-drop-after");
            }
          });

          frame.addEventListener("drop", (event) => {
            event.preventDefault();
            event.stopPropagation();

            if (!dragId || dragId === item.id) {
              clearDragStates();
              return;
            }

            moveItemToTarget(dragId, item.id, shouldInsertBefore(frame, event));

            clearDragStates();
            renderFrames();
          });

          const badge = document.createElement("div");

          badge.className = "gmpro-frame-number";
          badge.textContent = String(index + 1);

          const removeBtn = document.createElement("button");

          removeBtn.type = "button";
          removeBtn.className = "gmpro-frame-remove";

          removeBtn.setAttribute(
            "aria-label",
            strings.remove_frame || strings.remove || "Remove frame",
          );

          removeBtn.setAttribute(
            "title",
            strings.remove_frame || strings.remove || "Remove frame",
          );

          removeBtn.innerHTML = "&times;";

          removeBtn.addEventListener("click", async () => {
            const removedIndex = items.findIndex(
              (entry) => entry.id === item.id,
            );

            try {
              await removeSingleItem(item);
            } catch (error) {
              setStatus(error.message || strings.generic_error || "Error");
              return;
            }

            if (item.previewUrl) {
              URL.revokeObjectURL(item.previewUrl);
            }

            items = items.filter((entry) => entry.id !== item.id);

            renderFrames();

            if (isSliderLayout() && items.length > 0) {
              const nextIndex = Math.max(
                0,
                Math.min(
                  removedIndex,
                  Math.max(0, items.length - visibleFramesCount()),
                ),
              );

              requestAnimationFrame(() => {
                scrollToFrameByIndex(nextIndex);
              });
            }
          });

          const preview = document.createElement("img");

          preview.className = "gmpro-frame-preview";
          preview.alt = item.file.name;
          preview.src = item.previewUrl || "";

          const name = document.createElement("div");

          name.className = "gmpro-frame-name";
          name.textContent = item.file.name;

          const progressWrap = document.createElement("div");

          progressWrap.className = "gmpro-upload-progress";

          const progressBar = document.createElement("div");

          progressBar.className = "gmpro-upload-progress-bar";
          progressBar.style.width = `${item.progress || 0}%`;

          progressWrap.appendChild(progressBar);

          const intervalWrap = document.createElement("div");

          intervalWrap.className = "gmpro-frame-interval";

          const intervalLabel = document.createElement("label");

          intervalLabel.textContent = strings.interval_ms || "Interval (ms)";

          const minInterval = getMinInterval();
          const maxInterval = getMaxInterval();
          const defaultInterval = getDefaultInterval();

          const intervalInput = document.createElement("input");

          intervalInput.type = "number";
          intervalInput.min = String(minInterval);
          intervalInput.max = String(maxInterval);
          intervalInput.step = "10";
          intervalInput.value = String(item.interval);

          intervalInput.addEventListener("input", () => {
            const requested = Number(intervalInput.value || defaultInterval);

            item.interval = Math.max(
              minInterval,
              Math.min(
                maxInterval,
                Number.isFinite(requested) ? requested : defaultInterval,
              ),
            );
          });

          intervalInput.addEventListener("change", () => {
            intervalInput.value = String(item.interval);
          });

          intervalWrap.appendChild(intervalLabel);
          intervalWrap.appendChild(intervalInput);

          frame.appendChild(badge);
          frame.appendChild(removeBtn);
          frame.appendChild(preview);
          frame.appendChild(name);
          frame.appendChild(progressWrap);
          frame.appendChild(intervalWrap);

          framesContainer.appendChild(frame);
        });

        syncLayoutUi();

        if (isSliderLayout() && items.length > 0) {
          framesContainer.scrollLeft = previousScrollLeft;
        } else {
          framesContainer.scrollLeft = 0;
        }
      }

      async function removeSingleItem(item) {
        if (!item.tempToken || !item.tempSignature) {
          return;
        }

        const formData = new FormData();

        formData.append("action", "gmpro_clear_temp");
        formData.append("nonce", data.nonce || "");
        formData.append("temp_tokens[]", item.tempToken || "");
        formData.append("temp_signatures[]", item.tempSignature || "");

        const responseText = await fetchFormData(formData, data.ajaxUrl);

        const json = JSON.parse(responseText);

        if (!json || json.success === false) {
          throw new Error(
            (json && json.data && json.data.message) ||
              strings.generic_error ||
              "Error",
          );
        }
      }

      function moveItemToTarget(sourceId, targetId, insertBefore) {
        const sourceIndex = items.findIndex((entry) => entry.id === sourceId);

        const targetIndex = items.findIndex((entry) => entry.id === targetId);

        if (
          sourceIndex === -1 ||
          targetIndex === -1 ||
          sourceIndex === targetIndex
        ) {
          return;
        }

        const moved = items.splice(sourceIndex, 1)[0];

        let newTargetIndex = items.findIndex((entry) => entry.id === targetId);

        if (newTargetIndex === -1) {
          newTargetIndex = items.length;
        }

        const newIndex = insertBefore ? newTargetIndex : newTargetIndex + 1;

        items.splice(newIndex, 0, moved);
      }

      function shouldInsertBefore(frame, event) {
        const rect = frame.getBoundingClientRect();

        if (isSliderLayout()) {
          return event.clientX < rect.left + rect.width / 2;
        }

        return event.clientY < rect.top + rect.height / 2;
      }

      function updateDropIndicators(frame, event) {
        clearDragStates();

        const insertBefore = shouldInsertBefore(frame, event);

        frame.classList.add(
          insertBefore ? "gmpro-drop-before" : "gmpro-drop-after",
        );
      }

      function clearDragStates() {
        framesContainer.querySelectorAll(".gmpro-frame").forEach((frame) => {
          frame.classList.remove(
            "is-dragging",
            "gmpro-drop-before",
            "gmpro-drop-after",
          );
        });
      }

      function setStatus(message) {
        statusEl.textContent = message || "";
      }

      function getMinInterval() {
        const parsed = Number(data.minIntervalMs || 100);

        return Number.isFinite(parsed) ? Math.max(100, parsed) : 100;
      }

      function getMaxInterval() {
        const minInterval = getMinInterval();
        const parsed = Number(data.maxIntervalMs || 10000);

        return Number.isFinite(parsed)
          ? Math.max(minInterval, parsed)
          : Math.max(minInterval, 10000);
      }

      function getDefaultInterval() {
        const minInterval = getMinInterval();
        const maxInterval = getMaxInterval();
        const parsed = Number(data.defaultIntervalMs || 500);
        const requested = Number.isFinite(parsed) ? parsed : 500;

        return Math.max(minInterval, Math.min(maxInterval, requested));
      }

      function isSliderLayout() {
        return (
          (builder.dataset.frameLayout || data.frameLayout || "grid") ===
          "slider"
        );
      }

      function configuredFramesPerRow() {
        const rawValue = builder.dataset.framesPerRow || data.framesPerRow || 3;

        const parsed = Number(rawValue);

        if (!Number.isFinite(parsed)) {
          return 3;
        }

        return Math.max(1, Math.min(3, parsed));
      }

      function visibleFramesCount() {
        if (!isSliderLayout()) {
          return 1;
        }

        const width =
          window.innerWidth || document.documentElement.clientWidth || 0;

        if (width <= 760) {
          return 1;
        }

        if (width <= 1024) {
          return Math.min(2, configuredFramesPerRow());
        }

        return configuredFramesPerRow();
      }

      function syncLayoutUi() {
        const hasSliderItems = isSliderLayout() && items.length > 0;

        const shouldShowFramesTitle =
          items.length > 0 || String(builder.dataset.isAdmin || "0") === "1";

        if (framesTitle) {
          framesTitle.hidden = !shouldShowFramesTitle;
        }

        if (sliderControls) {
          sliderControls.hidden = !hasSliderItems;
        }

        framesWrap.classList.toggle("gmpro-has-slider-items", hasSliderItems);

        const enoughToSlide = items.length > visibleFramesCount();

        if (prevBtn) {
          prevBtn.disabled = !hasSliderItems || !enoughToSlide;
        }

        if (nextBtn) {
          nextBtn.disabled = !hasSliderItems || !enoughToSlide;
        }

        if (clearBtn) {
          clearBtn.hidden = items.length === 0;
          clearBtn.disabled = items.length === 0;
        }
      }

      function bindSliderControls() {
        if (prevBtn) {
          prevBtn.addEventListener("click", () => {
            if (!isSliderLayout()) {
              return;
            }

            scrollByPage(-1);
          });
        }

        if (nextBtn) {
          nextBtn.addEventListener("click", () => {
            if (!isSliderLayout()) {
              return;
            }

            scrollByPage(1);
          });
        }
      }

      function scrollByPage(direction) {
        const firstFrame = framesContainer.querySelector(".gmpro-frame");

        const gap = getFramesGap();

        const frameWidth = firstFrame
          ? firstFrame.getBoundingClientRect().width + gap
          : framesContainer.clientWidth;

        const amount = frameWidth * visibleFramesCount();

        const rtl = (data.dir || document.dir || "ltr") === "rtl";

        const signedDirection = rtl ? -direction : direction;

        framesContainer.scrollBy({
          left: amount * signedDirection,
          behavior: "smooth",
        });
      }

      function getFramesGap() {
        const styles = window.getComputedStyle(framesContainer);

        const gapValue = parseFloat(styles.columnGap || styles.gap || "16");

        return Number.isFinite(gapValue) ? gapValue : 16;
      }

      function scrollToFrameByIndex(index) {
        const frames = framesContainer.querySelectorAll(".gmpro-frame");

        const frame = frames[index];

        if (!frame) {
          return;
        }

        const rtl = (data.dir || document.dir || "ltr") === "rtl";

        const leftTarget = rtl
          ? frame.offsetLeft - (framesContainer.clientWidth - frame.clientWidth)
          : frame.offsetLeft;

        framesContainer.scrollTo({
          left: leftTarget,
          behavior: "smooth",
        });
      }

      function bindSliderDragScroll() {
        framesContainer.addEventListener("pointerdown", (event) => {
          if (!isSliderLayout()) {
            return;
          }

          if (
            event.target.closest("input, button, label") ||
            event.target.closest(".gmpro-frame-remove")
          ) {
            return;
          }

          isPointerDragging = true;
          pointerMoved = false;
          pointerStartX = event.clientX;
          pointerStartScrollLeft = framesContainer.scrollLeft;

          framesContainer.classList.add("is-pointer-down");

          try {
            framesContainer.setPointerCapture(event.pointerId);
          } catch (error) {
            // Pointer capture is optional.
          }
        });

        framesContainer.addEventListener("pointermove", (event) => {
          if (!isSliderLayout() || !isPointerDragging) {
            return;
          }

          const deltaX = event.clientX - pointerStartX;

          if (Math.abs(deltaX) > 4) {
            pointerMoved = true;
          }

          framesContainer.scrollLeft = pointerStartScrollLeft - deltaX;
        });

        const stopPointerDrag = (event) => {
          if (!isPointerDragging) {
            return;
          }

          isPointerDragging = false;

          framesContainer.classList.remove("is-pointer-down");

          if (event && typeof event.pointerId !== "undefined") {
            try {
              framesContainer.releasePointerCapture(event.pointerId);
            } catch (error) {
              // Pointer capture may already be released.
            }
          }
        };

        framesContainer.addEventListener("pointerup", stopPointerDrag);

        framesContainer.addEventListener("pointercancel", stopPointerDrag);

        framesContainer.addEventListener("pointerleave", stopPointerDrag);

        framesContainer.addEventListener(
          "click",
          (event) => {
            if (pointerMoved) {
              event.preventDefault();
              event.stopPropagation();
              pointerMoved = false;
            }
          },
          true,
        );
      }

      framesContainer.addEventListener("dragover", (event) => {
        event.preventDefault();
      });

      window.addEventListener("resize", syncLayoutUi);
    });
  }

  function initStatsBulkActions() {
    const selectAllA = document.getElementById("gmpro-select-all-gifs");

    const selectAllB = document.getElementById("gmpro-select-all-gifs-head");

    const bulkDeleteBtn = document.getElementById("gmpro-delete-selected-gifs");

    function getCheckboxes() {
      return Array.from(document.querySelectorAll(".gmpro-media-checkbox"));
    }

    function syncMasterCheckboxes() {
      const checkboxes = getCheckboxes();

      const allChecked =
        checkboxes.length > 0 &&
        checkboxes.every((checkbox) => checkbox.checked);

      if (selectAllA) {
        selectAllA.checked = allChecked;
      }

      if (selectAllB) {
        selectAllB.checked = allChecked;
      }
    }

    function setAllCheckboxes(checked) {
      getCheckboxes().forEach((checkbox) => {
        checkbox.checked = checked;
      });

      if (selectAllA) {
        selectAllA.checked = checked;
      }

      if (selectAllB) {
        selectAllB.checked = checked;
      }
    }

    if (selectAllA) {
      selectAllA.addEventListener("change", () => {
        setAllCheckboxes(selectAllA.checked);
      });
    }

    if (selectAllB) {
      selectAllB.addEventListener("change", () => {
        setAllCheckboxes(selectAllB.checked);
      });
    }

    getCheckboxes().forEach((checkbox) => {
      checkbox.addEventListener("change", syncMasterCheckboxes);
    });

    if (bulkDeleteBtn) {
      bulkDeleteBtn.addEventListener("click", async () => {
        const ids = getCheckboxes()
          .filter((checkbox) => checkbox.checked)
          .map((checkbox) => checkbox.value);

        if (ids.length === 0) {
          return;
        }

        if (!confirm(strings.confirm_delete || "Delete this item?")) {
          return;
        }

        const formData = new FormData();

        formData.append("action", "gmpro_delete_media_bulk");

        formData.append("nonce", data.adminNonce || "");

        ids.forEach((id) => {
          formData.append("ids[]", id);
        });

        try {
          const responseText = await fetchFormData(formData, data.ajaxUrl);

          const json = JSON.parse(responseText);

          if (!json || !json.success) {
            throw new Error(
              (json && json.data && json.data.message) ||
                strings.generic_error ||
                "Error",
            );
          }

          window.location.reload();
        } catch (error) {
          alert(error.message || strings.generic_error || "Error");
        }
      });
    }

    document.querySelectorAll(".gmpro-delete-media").forEach((btn) => {
      btn.addEventListener("click", async () => {
        if (!confirm(strings.confirm_delete || "Delete this item?")) {
          return;
        }

        const id = btn.getAttribute("data-id");
        const formData = new FormData();

        formData.append("action", "gmpro_delete_media");

        formData.append("nonce", data.adminNonce || "");

        formData.append("id", id || "");

        try {
          const responseText = await fetchFormData(formData, data.ajaxUrl);

          const json = JSON.parse(responseText);

          if (!json || !json.success) {
            throw new Error(
              (json && json.data && json.data.message) ||
                strings.generic_error ||
                "Error",
            );
          }

          window.location.reload();
        } catch (error) {
          alert(error.message || strings.generic_error || "Error");
        }
      });
    });
  }

  function getMaxFilesErrorMessage(maxImages) {
    const template =
      strings.max_files_error_with_count ||
      "Too many files selected. Maximum allowed: %d.";

    return template.replace("%d", String(maxImages));
  }

  function updateFileProgress(items, loaded, total) {
    if (!Array.isArray(items) || items.length === 0 || !total) {
      return;
    }

    let accumulated = 0;

    items.forEach((item) => {
      const start = accumulated;
      const end = accumulated + item.file.size;

      accumulated = end;

      let percent = 0;

      if (loaded >= end) {
        percent = 100;
      } else if (loaded > start) {
        percent = Math.max(
          0,
          Math.min(100, ((loaded - start) / item.file.size) * 100),
        );
      }

      item.progress = percent;
    });
  }

  function setAllProgressComplete(items) {
    items.forEach((item) => {
      item.progress = 100;
    });
  }

  function uploadTempWithProgress({
    items,
    nonce,
    captchaToken,
    ajaxUrl,
    onProgress,
  }) {
    return new Promise((resolve, reject) => {
      const xhr = new XMLHttpRequest();
      const formData = new FormData();

      formData.append("action", "gmpro_upload_temp");

      formData.append("nonce", nonce);

      if (captchaToken) {
        formData.append("captcha_token", captchaToken);
      }

      items.forEach((item) => {
        formData.append("files[]", item.file, item.file.name);
      });

      xhr.open("POST", ajaxUrl, true);
      xhr.withCredentials = true;

      xhr.upload.addEventListener("progress", (event) => {
        if (event.lengthComputable && typeof onProgress === "function") {
          onProgress(event.loaded, event.total);
        }
      });

      xhr.onload = () => {
        if (xhr.status >= 200 && xhr.status < 300) {
          resolve(xhr.responseText);
          return;
        }

        reject(
          new Error(
            getAjaxErrorMessage(
              xhr.responseText,
              xhr.status,
              strings.upload_temp_failed ||
                "Image upload failed. Please try again.",
            ),
          ),
        );
      };

      xhr.onerror = () => {
        reject(
          new Error(
            strings.upload_temp_failed ||
              "Image upload failed. Please try again.",
          ),
        );
      };

      xhr.send(formData);
    });
  }

  function getAjaxErrorMessage(responseText, status, fallback) {
    const text = String(responseText || "").trim();

    if (text) {
      try {
        const json = JSON.parse(text);

        if (
          json &&
          json.data &&
          typeof json.data.message === "string" &&
          json.data.message.trim()
        ) {
          return json.data.message.trim();
        }
      } catch (error) {
        // The response was not JSON.
      }
    }

    if (status === 413) {
      return (
        strings.max_file_size_error ||
        "The upload is larger than the server allows."
      );
    }

    if (status === 403 && text === "-1") {
      return "The security token expired. Refresh the page and try again.";
    }

    if (status > 0) {
      return `${fallback} (HTTP ${status})`;
    }

    return fallback;
  }

  function uploadGenerateWithProgress({
    items,
    nonce,
    captchaToken,
    ajaxUrl,
    onProgress,
  }) {
    return new Promise((resolve, reject) => {
      const xhr = new XMLHttpRequest();
      const formData = new FormData();

      formData.append("action", "gmpro_generate");

      formData.append("nonce", nonce);

      if (captchaToken) {
        formData.append("captcha_token", captchaToken);
      }

      items.forEach((item) => {
        formData.append("files[]", item.file, item.file.name);

        formData.append("intervals[]", String(item.interval));
      });

      xhr.open("POST", ajaxUrl, true);
      xhr.withCredentials = true;

      xhr.upload.addEventListener("progress", (event) => {
        if (event.lengthComputable && typeof onProgress === "function") {
          onProgress(event.loaded, event.total);
        }
      });

      xhr.onload = () => {
        if (xhr.status >= 200 && xhr.status < 300) {
          resolve(xhr.responseText);
          return;
        }

        reject(
          new Error(
            getAjaxErrorMessage(
              xhr.responseText,
              xhr.status,
              strings.generation_error || "GIF generation failed.",
            ),
          ),
        );
      };

      xhr.onerror = () => {
        reject(new Error(strings.generation_error || "GIF generation failed."));
      };

      xhr.send(formData);
    });
  }

  async function fetchFormData(formData, ajaxUrl) {
    const response = await fetch(ajaxUrl, {
      method: "POST",
      body: formData,
      credentials: "same-origin",
    });

    const responseText = await response.text();

    if (!response.ok) {
      throw new Error(
        getAjaxErrorMessage(
          responseText,
          response.status,
          strings.generic_error || "Request failed.",
        ),
      );
    }

    return responseText;
  }

  async function getCaptchaToken(actionName) {
    if (
      !data.recaptchaSiteKey ||
      !window.grecaptcha ||
      !window.grecaptcha.execute
    ) {
      return "";
    }

    return new Promise((resolve) => {
      window.grecaptcha.ready(() => {
        window.grecaptcha
          .execute(data.recaptchaSiteKey, {
            action: actionName || "gmpro_generate",
          })
          .then((token) => {
            resolve(token || "");
          })
          .catch(() => {
            resolve("");
          });
      });
    });
  }

  function escapeHtml(value) {
    return String(value)
      .replaceAll("&", "&amp;")
      .replaceAll("<", "&lt;")
      .replaceAll(">", "&gt;")
      .replaceAll('"', "&quot;")
      .replaceAll("'", "&#039;");
  }
})();
