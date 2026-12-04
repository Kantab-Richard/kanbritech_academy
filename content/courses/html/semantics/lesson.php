<h2>Understand the topic</h2>
<p>Semantic HTML selects elements for their meaning. An article is a self-contained composition, a section groups related content normally with a heading, and time can provide machine-readable dates. Native semantics help accessibility tools and make code easier to understand. A generic wrapper remains useful when no specific semantic element accurately describes the content.</p>
<h2>Worked example</h2>
<pre><code>&lt;article&gt;
  &lt;h2&gt;New reading room opens&lt;/h2&gt;
  &lt;p&gt;Published &lt;time datetime=&quot;2026-10-14&quot;&gt;14 October 2026&lt;/time&gt;&lt;/p&gt;
  &lt;p&gt;The library now has a quiet study area.&lt;/p&gt;
&lt;/article&gt;</code></pre>
<p>The story can stand on its own, so article fits. The time element pairs a human-friendly date with a standardized datetime value.</p>
<h2>Practice</h2>
<p>Mark up an event date using time and a valid machine-readable date.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;time datetime=&quot;2026-11-07&quot;&gt;7 November 2026&lt;/time&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>Do not add role=&quot;button&quot; to a div when a real button already provides the needed semantics and keyboard behavior.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
