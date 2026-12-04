<h2>Understand the topic</h2>
<p>An id uniquely identifies an element within a document. It can be a fragment destination, a label target, or a JavaScript lookup target. CSS id selectors start with #, although classes are often more reusable for styling. Use readable IDs and maintain uniqueness when repeating components or inserting content dynamically.</p>
<h2>Worked example</h2>
<pre><code>&lt;label for=&quot;student-name&quot;&gt;Student name&lt;/label&gt;
&lt;input id=&quot;student-name&quot; name=&quot;student_name&quot; autocomplete=&quot;name&quot;&gt;</code></pre>
<p>The label for value matches the input id. The name attribute is separate: it identifies the field in submitted form data.</p>
<h2>Practice</h2>
<p>Create a heading with an id and a link that jumps to it.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;a href=&quot;#opening-hours&quot;&gt;Opening hours&lt;/a&gt;
&lt;h2 id=&quot;opening-hours&quot;&gt;Opening hours&lt;/h2&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>Do not reuse an id on multiple fields. Duplicate IDs can break labels, fragments, and JavaScript selection.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
