<article class="lesson-article">
  <h1>Variables and Output</h1>
  <p>Store values and print dynamic content into server-rendered pages.</p>

  <h2>Why this matters</h2>
  <p>This lesson helps you build a strong foundation in PHP. The goal is not to memorize words. The goal is to understand what problem this topic solves and how to use it in a real project.</p>

  <h2>Core idea</h2>
  <p>PHP work is about server-side rendering, request handling, reusable templates, and database-ready logic. In <strong>Variables and Output</strong>, focus on the main pattern first. Once the pattern is clear, the details become easier to remember.</p>

  <h2>How to think about it</h2>
  <ol>
    <li>Ask what the page, program, or system needs to do.</li>
    <li>Choose the smallest piece that solves that need.</li>
    <li>Write it clearly, then test it with one simple example.</li>
    <li>Improve names, structure, and spacing after the idea works.</li>
  </ol>

  <h2>Example</h2>
  <pre><code>&amp;lt;?php
$name = htmlspecialchars($_POST[&quot;name&quot;] ?? &quot;Student&quot;);
echo &quot;Welcome, &quot; . $name;
?&amp;gt;</code></pre>

  <h2>Good habit</h2>
  <p>Escape output, keep repeated layout in includes, and validate input before using it.</p>

  <h2>Common mistakes</h2>
  <ul>
    <li>Trying to learn too many new ideas at the same time.</li>
    <li>Copying code without changing it and checking the result.</li>
    <li>Ignoring names, structure, and readability until the project becomes confusing.</li>
  </ul>

  <h2>Practice task</h2>
  <p>Open the live example for this topic, change the text, adjust one visual detail, and refresh the lesson. Then write one sentence explaining what changed and why.</p>
</article>
