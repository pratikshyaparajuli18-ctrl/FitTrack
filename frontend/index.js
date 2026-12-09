const $ = (selector, root = document) => root.querySelector(selector);
const base = new URL("./", document.currentScript.src);
const token = $('meta[name="workout-csrf"]')?.content;
const api = "index.php?workouts=1";
const workoutStatus = $("#workout-status");
const catalog = new Map(),
  saved = new Map(),
  entries = new Map();
let presets = [],
  workout,
  animation;

function node(tag, text = "", className = "") {
  const element = document.createElement(tag);
  element.textContent = text;
  element.className = className;
  return element;
}

function message(element, text) {
  element.textContent = text;
  element.hidden = !text;
}

async function json(path, body) {
  const options = body && {
    method: "POST",
    headers: { "Content-Type": "application/json", "X-CSRF-Token": token },
    body: JSON.stringify(body),
  };
  const response = await fetch(new URL(path, base), options);
  const data = await response.json().catch(() => null);
  if (!response.ok || !data)
    throw new Error(data?.error ?? "The request failed. Try again.");
  return data;
}

function nameOf(id) {
  return catalog.get(id)?.name ?? id.replaceAll("-", " ");
}

function buttons(list, className, items, label, active, choose) {
  list.replaceChildren(
    ...items.map((item) => {
      const button = node("button", label(item), className);
      button.classList.toggle("is-selected", item === active);
      button.onclick = () => {
        $(".is-selected", list)?.classList.remove("is-selected");
        button.classList.add("is-selected");
        choose(item);
      };
      return button;
    }),
  );
}

function selectWorkout(selected) {
  workout = selected;
  message(workoutStatus, "");
  $("#workout-name").textContent = workout?.name ?? "No workouts available";
  const exercises = workout?.exercises ?? [];
  const count =
    exercises.length + (exercises.length === 1 ? " exercise" : " exercises");
  $("#workout-info").textContent = workout
    ? [workout.description, count].filter(Boolean).join("\n")
    : "";
  buttons(
    $("#exercise-list"),
    "exercise",
    exercises,
    (entry) => nameOf(entry.exercise_id),
    exercises[0],
    selectExercise,
  );
  selectExercise(exercises[0]);
}

function renderWorkouts(active = workout) {
  const list = [...presets, ...saved.values()];
  active ??= list[0];
  buttons(
    $("#workout-list"),
    "workout",
    list,
    (item) => item.name,
    active,
    selectWorkout,
  );
  if (active !== workout || !active) selectWorkout(active);
}

function selectExercise(entry) {
  const exercise = catalog.get(entry?.exercise_id);
  $("#exercise-name").textContent = entry
    ? nameOf(entry.exercise_id)
    : "Exercise preview";
  const details = Object.entries({
    Equipment: exercise?.equipmentLabel,
    "Main muscles": exercise?.muscles?.primary?.join(", ").replaceAll("_", " "),
    Difficulty: exercise?.level,
    Sets: entry?.sets,
    Reps: entry?.reps,
  })
    .filter(([, value]) => value != null && value !== "")
    .map(([label, value]) => label + ": " + value);
  if (entry?.notes) details.push(entry.notes);
  $("#exercise-info").textContent = details.join("\n");
  showImages(
    exercise,
    entry ? "Preview unavailable." : "Choose a workout to see its exercises.",
  );
}

async function showImages(exercise, empty) {
  clearInterval(animation);
  const preview = $("#current-image");
  const frames = (exercise?.frames ?? []).filter(
    (frame) => exercise.images?.[frame],
  );
  const placeholder = node(
    "p",
    frames.length ? "Loading preview…" : empty,
    "media-placeholder",
  );
  preview.replaceChildren(placeholder);
  const images = (
    await Promise.all(
      frames.map((frame) => {
        const image = new Image();
        image.alt = exercise.name + ": " + frame + " position";
        image.src = new URL("images-db/" + exercise.images[frame], base).href;
        return image.decode().then(
          () => image,
          () => null,
        );
      }),
    )
  ).filter(Boolean);
  placeholder.textContent = empty;
  if (!placeholder.isConnected || !images.length) return;
  preview.replaceChildren(images[0]);
  if (images.length === 1) return;

  const motion = matchMedia("(prefers-reduced-motion: reduce)");
  let frame = 0;
  animation = setInterval(() => {
    if (motion.matches || document.hidden) return;
    frame = (frame + 1) % images.length;
    preview.replaceChildren(images[frame]);
  }, 1000);
}

function renderHistory() {
  const history = [...entries.values()].sort(
    (a, b) => b.completed_on.localeCompare(a.completed_on) || b.id - a.id,
  );
  $("#history-list").replaceChildren(
    ...history.map((entry) => {
      const item = node("li", "", "history-entry");
      const heading = node("div", "", "history-heading");
      const date = new Date(entry.completed_on + "T12:00:00");
      const time = node(
        "time",
        date.toLocaleDateString(undefined, { dateStyle: "medium" }),
      );
      time.dateTime = entry.completed_on;
      heading.append(node("h3", entry.name), time);
      item.append(heading, node("p", entry.exercises.join(", "), "muted"));
      if (entry.notes) item.append(node("p", entry.notes, "history-notes"));
      return item;
    }),
  );
  message(
    $("#history-status"),
    history.length ? "" : "No workouts logged yet.",
  );
}

function saveForm(dialog, fields, save) {
  const form = $("form", dialog),
    error = $(".form-error", form);
  let lastBody, requestId;
  $("[data-close]", form).onclick = () => dialog.close();
  dialog.oncancel = (event) => {
    if (form.inert) event.preventDefault();
  };
  dialog.onclose = () => {
    lastBody = undefined;
    message(error, "");
  };
  form.onsubmit = async (event) => {
    event.preventDefault();
    if (form.inert || event.submitter?.disabled) return;
    const body = { ...Object.fromEntries(new FormData(form)), ...fields() };
    const key = JSON.stringify(body);
    if (key !== lastBody) {
      lastBody = key;
      requestId = Array.from(
        crypto.getRandomValues(new Uint8Array(16)),
        (byte) => byte.toString(16).padStart(2, "0"),
      ).join("");
    }
    form.inert = true;
    message(error, "");
    try {
      save(await json(api, { ...body, request_id: requestId }));
      dialog.close();
    } catch (failure) {
      message(error, failure.message);
    } finally {
      form.inert = false;
    }
  };
}

function setupBuilder(catalogLoading) {
  const dialog = $("#create-dialog"),
    search = $("#exercise-search");
  const choice = $("#exercise-choice"),
    add = $("#add-exercise"),
    chosen = $("#chosen-exercises");
  const ids = new Set();
  function refresh(empty = "No matching exercises") {
    const term = search.value.trim().toLowerCase();
    const matches = [...catalog.values()].filter((exercise) => {
      const names = [exercise.name, ...(exercise.aliases ?? [])];
      return (
        !ids.has(exercise.id) &&
        exercise.frames?.some((frame) => exercise.images?.[frame]) &&
        names.some((name) => name.toLowerCase().includes(term))
      );
    });
    choice.replaceChildren(
      ...matches.map((exercise) => new Option(exercise.name, exercise.id)),
    );
    choice.disabled = add.disabled = !matches.length;
    if (choice.disabled) choice.add(new Option(empty, ""));
    $('[type="submit"]', dialog).disabled = !ids.size;
  }
  search.oninput = () => refresh();
  add.onclick = () => {
    const id = choice.value,
      item = node("li"),
      remove = node("button", "Remove", "secondary");
    remove.type = "button";
    ids.add(id);
    remove.onclick = () => {
      ids.delete(id);
      item.remove();
      refresh();
    };
    item.append(node("span", nameOf(id)), remove);
    chosen.append(item);
    refresh();
  };
  $("#new-workout").onclick = async () => {
    $("form", dialog).reset();
    ids.clear();
    chosen.replaceChildren();
    refresh("Loading exercises…");
    dialog.showModal();
    if (!catalog.size) {
      await catalogLoading;
      refresh("Catalog unavailable. Refresh to try again.");
    }
  };
  saveForm(
    dialog,
    () => ({ action: "create", exercise_ids: [...ids] }),
    ({ workout: created }) => {
      saved.set(created.id, created);
      renderWorkouts(created);
      message(workoutStatus, "Workout saved.");
    },
  );
}

function setupLogger() {
  const dialog = $("#log-dialog");
  $("#log-workout").onclick = () => {
    if (!workout?.exercises.length) {
      message(workoutStatus, "Choose a workout with exercises to log.");
      return;
    }
    $("form", dialog).reset();
    $("#log-workout-name").textContent = workout.name;
    const now = new Date();
    const local = new Date(now.getTime() - now.getTimezoneOffset() * 60000);
    $("#workout-date").value = local.toISOString().slice(0, 10);
    dialog.showModal();
  };
  saveForm(
    dialog,
    () => ({ action: "log", workout_id: workout.id }),
    ({ entry }) => {
      entries.set(entry.id, entry);
      renderHistory();
      message(workoutStatus, "Workout logged.");
    },
  );
}

async function main() {
  const catalogLoading = json("images-db/exercises.json")
    .then(({ exercises }) => {
      exercises.sort((a, b) => a.name.localeCompare(b.name));
      for (const exercise of exercises) catalog.set(exercise.id, exercise);
    })
    .catch(() => {
      if (token)
        message(
          $("#catalog-status"),
          "Exercise catalog unavailable. Refresh to try again.",
        );
    });
  if (token) {
    setupBuilder(catalogLoading);
    setupLogger();
  }
  await catalogLoading;
  try {
    presets = (await json("workouts.json")).workouts ?? [];
    renderWorkouts();
  } catch {
    if (!workout)
      $("#workout-name").textContent = "Preset workouts unavailable";
  }
  if (!token) return;
  try {
    const account = await json(api);
    for (const item of account.workouts)
      if (!saved.has(item.id)) saved.set(item.id, item);
    for (const entry of account.history)
      if (!entries.has(entry.id)) entries.set(entry.id, entry);
    if (saved.size) renderWorkouts();
    renderHistory();
  } catch {
    message(
      $("#history-status"),
      "Could not load your workouts or history. Refresh to try again.",
    );
  }
}

main();
