<h2>Understand the topic</h2>
<p>Forms can contain inputs, selects, textareas, buttons, and grouped controls. fieldset and legend provide a group name for related choices. A label can reference a control by id or wrap it directly. Use appropriate controls rather than asking people to type every answer manually. output can represent a calculated result but does not replace submission logic.</p>
<h2>Worked example</h2>
<pre><code>&lt;form&gt;
&lt;fieldset&gt;&lt;legend&gt;Choose a workshop&lt;/legend&gt;
  &lt;label&gt;&lt;input type=&quot;radio&quot; name=&quot;course&quot; value=&quot;html&quot; checked&gt; HTML&lt;/label&gt;
  &lt;label&gt;&lt;input type=&quot;radio&quot; name=&quot;course&quot; value=&quot;css&quot;&gt; CSS&lt;/label&gt;
&lt;/fieldset&gt;
&lt;label for=&quot;session&quot;&gt;Session&lt;/label&gt;&lt;select id=&quot;session&quot; name=&quot;session&quot;&gt;&lt;option value=&quot;morning&quot;&gt;Morning&lt;/option&gt;&lt;option value=&quot;evening&quot;&gt;Evening&lt;/option&gt;&lt;/select&gt;
&lt;br&gt;&lt;label for=&quot;notes&quot;&gt;Access requirements&lt;/label&gt;&lt;br&gt;&lt;textarea id=&quot;notes&quot; name=&quot;notes&quot; rows=&quot;3&quot;&gt;&lt;/textarea&gt;
&lt;/form&gt;</code></pre>
<p>Both radio inputs share a name so only one can be selected. The legend identifies the group and the other controls have explicit labels.</p>
<h2>Practice</h2>
<p>Add a checkbox requesting a reminder, with a submitted value of yes.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;label&gt;&lt;input type=&quot;checkbox&quot; name=&quot;reminder&quot; value=&quot;yes&quot;&gt; Send me a reminder&lt;/label&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>Unchecked checkboxes are normally absent from form data. Do not assume they submit a false value automatically.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
