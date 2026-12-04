<h2>Understand the topic</h2>
<p>The Popover API can show temporary non-modal content in the browser top layer. Use a popover attribute on the target and popovertarget on its control button. An automatic popover supports light dismissal and keyboard dismissal in supporting browsers. It is not a modal dialog; use dialog with appropriate modal behavior when the rest of the page must become unavailable.</p>
<h2>Worked example</h2>
<pre><code>&lt;button type=&quot;button&quot; popovertarget=&quot;help&quot;&gt;Registration help&lt;/button&gt;
&lt;div id=&quot;help&quot; popover&gt;
  &lt;h2&gt;Before registering&lt;/h2&gt;
  &lt;p&gt;Have your contact details ready.&lt;/p&gt;
  &lt;button type=&quot;button&quot; popovertarget=&quot;help&quot; popovertargetaction=&quot;hide&quot;&gt;Close&lt;/button&gt;
&lt;/div&gt;</code></pre>
<p>The matching id connects the trigger to the popover. Older browsers need a fallback, such as keeping essential help text available elsewhere.</p>
<h2>Practice</h2>
<p>Write a button that explicitly hides a popover with id tips.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;button type=&quot;button&quot; popovertarget=&quot;tips&quot; popovertargetaction=&quot;hide&quot;&gt;Close tips&lt;/button&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>Do not assume a popover blocks interaction with the rest of the page. Popovers are non-modal.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
